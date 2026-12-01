<?php

namespace App\Services;

use App\Enums\AssetCondition;
use App\Enums\AssetImportStatus;
use App\Enums\AssetStatus;
use App\Imports\AssetRowsImport;
use App\Models\Asset;
use App\Models\AssetImport;
use App\Models\AssetLocationHistory;
use App\Models\AssetStatusHistory;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\FundingSource;
use App\Models\Room;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Handles validation preview and chunked confirmation for bulk Excel/CSV asset imports (FR-02.4).
 */
class AssetImportService
{
    public function __construct(
        private readonly InventoryCodeGenerator $codeGenerator,
    ) {}

    /**
     * Store uploaded spreadsheet, validate every row, and persist preview metadata.
     *
     * @return array{
     *   import: AssetImport,
     *   valid_preview: list<array<string, mixed>>,
     *   errors: list<array{row: int, inventory_code: string, name: string, messages: list<string>}>
     * }
     */
    public function preview(UploadedFile $file, User $actor): array
    {
        $path = $file->store('imports/assets', 'local');
        $fullPath = Storage::disk('local')->path($path);

        $analysis = $this->analyzeFile($fullPath);

        $import = AssetImport::query()->create([
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'uploaded_by' => $actor->id,
            'total_rows' => $analysis['total_rows'],
            'success_rows' => count($analysis['valid_rows']),
            'failed_rows' => count($analysis['errors']),
            'errors' => $analysis['errors'],
            'status' => AssetImportStatus::PREVIEW,
        ]);

        return [
            'import' => $import,
            'valid_preview' => array_slice(
                array_map(fn (array $row): array => [
                    'row' => $row['_row'],
                    'inventory_code' => $row['inventory_code'] ?: '(Otomatis)',
                    'name' => $row['name'],
                    'subcategory_name' => $row['_subcategory_name'],
                    'room_name' => $row['_room_name'],
                    'unit_name' => $row['_unit_name'],
                    'acquisition_value' => $row['acquisition_value'],
                ], $analysis['valid_rows']),
                0,
                25,
            ),
            'errors' => $analysis['errors'],
        ];
    }

    /**
     * Persist only valid rows from a previously previewed import in chunks.
     */
    public function confirm(AssetImport $import, User $actor): AssetImport
    {
        $fullPath = Storage::disk('local')->path($import->file_path);
        $analysis = $this->analyzeFile($fullPath);
        $threshold = (float) Settings::get('asset.capitalization_threshold');

        /** @var array<int, AssetSubcategory> $subcategories */
        $subcategories = AssetSubcategory::with('category')
            ->whereIn('id', array_unique(array_column($analysis['valid_rows'], 'subcategory_id')))
            ->get()
            ->keyBy('id')
            ->all();

        $reservedCodes = [];
        $insertedCount = 0;

        foreach (array_chunk($analysis['valid_rows'], 100) as $chunk) {
            DB::transaction(function () use ($chunk, $import, $actor, $threshold, $subcategories, &$reservedCodes, &$insertedCount): void {
                $now = now();

                foreach ($chunk as $row) {
                    $subcategory = $subcategories[$row['subcategory_id']];
                    $inventoryCode = $row['inventory_code'];

                    if ($inventoryCode === null || $inventoryCode === '') {
                        $inventoryCode = $this->codeGenerator->generate(
                            $subcategory->category,
                            null,
                            $reservedCodes,
                        );
                    }

                    $reservedCodes[$inventoryCode] = true;

                    $asset = Asset::query()->create([
                        'inventory_code' => $inventoryCode,
                        'name' => $row['name'],
                        'subcategory_id' => $row['subcategory_id'],
                        'bmd_code_id' => $row['bmd_code_id'],
                        'brand_id' => $row['brand_id'],
                        'model' => $row['model'],
                        'serial_number' => $row['serial_number'],
                        'room_id' => $row['room_id'],
                        'unit_id' => $row['unit_id'],
                        'acquisition_date' => $row['acquisition_date'],
                        'acquisition_value' => $row['acquisition_value'],
                        'residual_value' => $row['residual_value'],
                        'useful_life_months' => $row['useful_life_months'],
                        'funding_source_id' => $row['funding_source_id'],
                        'contract_number' => $row['contract_number'],
                        'vendor_id' => $row['vendor_id'],
                        'warranty_starts_on' => $row['warranty_starts_on'],
                        'warranty_ends_on' => $row['warranty_ends_on'],
                        'permit_number' => $row['permit_number'],
                        'risk_class' => $row['risk_class'],
                        'requires_calibration' => $row['requires_calibration'],
                        'manufacture_year' => $row['manufacture_year'],
                        'condition' => AssetCondition::BAIK,
                        'is_extracomptable' => $row['acquisition_value'] < $threshold,
                        'created_by' => $actor->id,
                    ]);

                    AssetStatusHistory::query()->create([
                        'asset_id' => $asset->id,
                        'from_status' => null,
                        'to_status' => AssetStatus::TERDAFTAR_DRAFT,
                        'from_condition' => null,
                        'to_condition' => AssetCondition::BAIK,
                        'reason' => 'Impor data aset massal',
                        'changed_by' => $actor->id,
                        'source_type' => $import->getMorphClass(),
                        'source_id' => $import->id,
                    ]);

                    AssetLocationHistory::query()->create([
                        'asset_id' => $asset->id,
                        'room_id' => $asset->room_id,
                        'unit_id' => $asset->unit_id,
                        'started_at' => $now,
                        'source_type' => $import->getMorphClass(),
                        'source_id' => $import->id,
                    ]);

                    $insertedCount++;
                }
            });
        }

        $import->update([
            'total_rows' => $analysis['total_rows'],
            'success_rows' => $insertedCount,
            'failed_rows' => count($analysis['errors']),
            'errors' => $analysis['errors'],
            'status' => AssetImportStatus::SELESAI,
        ]);

        activity('asset')
            ->performedOn($import)
            ->causedBy($actor)
            ->withProperties([
                'total_rows' => $import->total_rows,
                'success_rows' => $import->success_rows,
                'failed_rows' => $import->failed_rows,
            ])
            ->log("Impor data aset selesai ({$insertedCount} berhasil)");

        return $import->refresh();
    }

    /**
     * Parse and validate every row against master data & DB constraints.
     *
     * @return array{
     *   total_rows: int,
     *   valid_rows: list<array<string, mixed>>,
     *   errors: list<array{row: int, inventory_code: string, name: string, messages: list<string>}>
     * }
     */
    private function analyzeFile(string $fullPath): array
    {
        $sheets = Excel::toArray(new AssetRowsImport, $fullPath);
        $rawRows = $sheets[0] ?? [];

        // Preload master lookups once for O(1) validation on large files (500+ rows).
        $subcategories = AssetSubcategory::with('category')
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (AssetSubcategory $s): string => strtoupper(trim($s->code)));

        $bmdCodes = BmdCode::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (BmdCode $b): string => trim($b->code));

        $brands = Brand::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (Brand $b): string => mb_strtolower(trim($b->name)));

        $rooms = Room::query()
            ->with('unit')
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (Room $r): string => strtoupper(trim($r->code)));

        $fundingSources = FundingSource::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (FundingSource $f): string => strtoupper(trim($f->code)));

        $vendors = Vendor::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (Vendor $v): string => mb_strtolower(trim($v->name)));

        $existingCodes = Asset::query()->pluck('inventory_code')
            ->mapWithKeys(fn (string $code): array => [strtoupper($code) => true])
            ->all();

        $existingBrandSerials = Asset::query()
            ->whereNotNull('serial_number')
            ->get(['brand_id', 'serial_number'])
            ->mapWithKeys(fn (Asset $asset): array => [
                $asset->brand_id.'|'.mb_strtolower(trim((string) $asset->serial_number)) => true,
            ])
            ->all();

        $today = now('Asia/Jakarta')->endOfDay();
        $currentYear = (int) now('Asia/Jakarta')->format('Y');

        $validRows = [];
        $errors = [];
        $totalRows = 0;

        foreach ($rawRows as $index => $raw) {
            // Skip rows where every cell is empty
            $hasAnyValue = collect($raw)->contains(fn ($value): bool => trim((string) $value) !== '');
            if (! $hasAnyValue) {
                continue;
            }

            $totalRows++;
            $excelRowNumber = $index + 2; // Row 1 is the heading row
            $rowErrors = [];

            $inventoryCode = trim((string) ($raw['kode_inventaris'] ?? ''));
            $name = trim((string) ($raw['nama_aset'] ?? ''));
            $subCode = strtoupper(trim((string) ($raw['kode_subkategori'] ?? '')));
            $bmdCodeStr = trim((string) ($raw['kode_bmd'] ?? ''));
            $brandName = trim((string) ($raw['merek'] ?? ''));
            $model = trim((string) ($raw['model_tipe'] ?? ''));
            $serial = trim((string) ($raw['nomor_seri'] ?? ''));
            $roomCode = strtoupper(trim((string) ($raw['kode_ruangan'] ?? '')));
            $acqDateRaw = $raw['tanggal_perolehan'] ?? null;
            $acqValueRaw = $raw['nilai_perolehan'] ?? null;
            $fundingCode = strtoupper(trim((string) ($raw['kode_sumber_dana'] ?? '')));

            if ($name === '') {
                $rowErrors[] = 'Nama aset wajib diisi.';
            }

            $subcategory = $subCode !== '' ? ($subcategories[$subCode] ?? null) : null;
            if ($subCode === '') {
                $rowErrors[] = 'Kode sub-kategori wajib diisi.';
            } elseif ($subcategory === null) {
                $rowErrors[] = "Kode sub-kategori '{$subCode}' tidak ditemukan atau nonaktif.";
            }

            $bmdCode = $bmdCodeStr !== '' ? ($bmdCodes[$bmdCodeStr] ?? null) : null;
            if ($bmdCodeStr === '') {
                $rowErrors[] = 'Kode BMD wajib diisi.';
            } elseif ($bmdCode === null) {
                $rowErrors[] = "Kode BMD '{$bmdCodeStr}' tidak ditemukan atau nonaktif.";
            }

            $brand = $brandName !== '' ? ($brands[mb_strtolower($brandName)] ?? null) : null;
            if ($brandName === '') {
                $rowErrors[] = 'Merek wajib diisi.';
            } elseif ($brand === null) {
                $rowErrors[] = "Merek '{$brandName}' tidak ditemukan atau nonaktif.";
            }

            if ($model === '') {
                $rowErrors[] = 'Model/tipe wajib diisi.';
            }

            if ($serial === '') {
                $rowErrors[] = 'Nomor seri wajib diisi.';
            }

            $room = $roomCode !== '' ? ($rooms[$roomCode] ?? null) : null;
            if ($roomCode === '') {
                $rowErrors[] = 'Kode ruangan wajib diisi.';
            } elseif ($room === null || ! $room->unit?->is_active) {
                $rowErrors[] = "Kode ruangan '{$roomCode}' tidak ditemukan atau nonaktif.";
            }

            $acqDate = $this->parseDate($acqDateRaw);
            if ($acqDateRaw === null || trim((string) $acqDateRaw) === '') {
                $rowErrors[] = 'Tanggal perolehan wajib diisi.';
            } elseif ($acqDate === null) {
                $rowErrors[] = 'Format tanggal perolehan tidak valid (gunakan YYYY-MM-DD).';
            } elseif ($acqDate->gt($today)) {
                $rowErrors[] = 'Tanggal perolehan tidak boleh di masa depan.';
            }

            $acqValue = $this->parseNumeric($acqValueRaw);
            if ($acqValueRaw === null || trim((string) $acqValueRaw) === '') {
                $rowErrors[] = 'Nilai perolehan wajib diisi.';
            } elseif ($acqValue === null || $acqValue < 0) {
                $rowErrors[] = 'Nilai perolehan harus berupa angka minimal 0.';
            }

            $funding = $fundingCode !== '' ? ($fundingSources[$fundingCode] ?? null) : null;
            if ($fundingCode === '') {
                $rowErrors[] = 'Kode sumber dana wajib diisi.';
            } elseif ($funding === null) {
                $rowErrors[] = "Kode sumber dana '{$fundingCode}' tidak ditemukan atau nonaktif.";
            }

            // Optional fields
            $residualRaw = $raw['nilai_residu'] ?? null;
            $residualValue = 0.0;
            if ($residualRaw !== null && trim((string) $residualRaw) !== '') {
                $parsedResidual = $this->parseNumeric($residualRaw);
                if ($parsedResidual === null || $parsedResidual < 0) {
                    $rowErrors[] = 'Nilai residu harus berupa angka minimal 0.';
                } elseif ($acqValue !== null && $parsedResidual > $acqValue) {
                    $rowErrors[] = 'Nilai residu tidak boleh melebihi nilai perolehan.';
                } else {
                    $residualValue = $parsedResidual;
                }
            }

            $usefulLifeRaw = $raw['umur_ekonomis_bulan'] ?? null;
            $usefulLife = $subcategory?->default_useful_life_months ?? 60;
            if ($usefulLifeRaw !== null && trim((string) $usefulLifeRaw) !== '') {
                if (! is_numeric($usefulLifeRaw) || (int) $usefulLifeRaw < 1 || (int) $usefulLifeRaw > 600) {
                    $rowErrors[] = 'Umur ekonomis harus bilangan bulat antara 1–600 bulan.';
                } else {
                    $usefulLife = (int) $usefulLifeRaw;
                }
            }

            $vendorName = trim((string) ($raw['nama_vendor'] ?? ''));
            $vendor = null;
            if ($vendorName !== '') {
                $vendor = $vendors[mb_strtolower($vendorName)] ?? null;
                if ($vendor === null) {
                    $rowErrors[] = "Vendor '{$vendorName}' tidak ditemukan atau nonaktif.";
                }
            }

            $warrantyStartRaw = $raw['garansi_mulai'] ?? null;
            $warrantyEndRaw = $raw['garansi_selesai'] ?? null;
            $warrantyStart = null;
            $warrantyEnd = null;
            if ($warrantyStartRaw !== null && trim((string) $warrantyStartRaw) !== '') {
                $warrantyStart = $this->parseDate($warrantyStartRaw);
                if ($warrantyStart === null) {
                    $rowErrors[] = 'Format tanggal mulai garansi tidak valid.';
                }
            }
            if ($warrantyEndRaw !== null && trim((string) $warrantyEndRaw) !== '') {
                $warrantyEnd = $this->parseDate($warrantyEndRaw);
                if ($warrantyEnd === null) {
                    $rowErrors[] = 'Format tanggal akhir garansi tidak valid.';
                } elseif ($warrantyStart !== null && $warrantyEnd->lt($warrantyStart)) {
                    $rowErrors[] = 'Tanggal akhir garansi tidak boleh sebelum tanggal mulai garansi.';
                }
            }

            $requiresCalibration = $subcategory?->requires_calibration ?? false;
            $calRaw = strtoupper(trim((string) ($raw['wajib_kalibrasi'] ?? '')));
            if ($calRaw !== '') {
                if (in_array($calRaw, ['YA', 'YES', '1', 'TRUE'], true)) {
                    $requiresCalibration = true;
                } elseif (in_array($calRaw, ['TIDAK', 'NO', '0', 'FALSE'], true)) {
                    $requiresCalibration = false;
                } else {
                    $rowErrors[] = "Nilai wajib_kalibrasi '{$calRaw}' harus YA atau TIDAK.";
                }
            }

            $yearRaw = $raw['tahun_pembuatan'] ?? null;
            $manufactureYear = null;
            if ($yearRaw !== null && trim((string) $yearRaw) !== '') {
                if (! is_numeric($yearRaw) || (int) $yearRaw < 1950 || (int) $yearRaw > $currentYear) {
                    $rowErrors[] = "Tahun pembuatan harus antara 1950 dan {$currentYear}.";
                } else {
                    $manufactureYear = (int) $yearRaw;
                }
            }

            // Duplicate checks (DB + earlier valid rows in same file)
            if ($inventoryCode !== '') {
                $upperCode = strtoupper($inventoryCode);
                if (isset($existingCodes[$upperCode])) {
                    $rowErrors[] = "Kode inventaris '{$inventoryCode}' sudah terdaftar atau duplikat di file.";
                }
            }

            if ($brand !== null && $serial !== '') {
                $pairKey = $brand->id.'|'.mb_strtolower($serial);
                if (isset($existingBrandSerials[$pairKey])) {
                    $rowErrors[] = "Kombinasi merek '{$brand->name}' dan nomor seri '{$serial}' sudah terdaftar atau duplikat di file.";
                }
            }

            if ($rowErrors !== []) {
                $errors[] = [
                    'row' => $excelRowNumber,
                    'inventory_code' => $inventoryCode,
                    'name' => $name,
                    'messages' => $rowErrors,
                ];

                continue;
            }

            if ($inventoryCode !== '') {
                $existingCodes[strtoupper($inventoryCode)] = true;
            }
            $existingBrandSerials[$brand->id.'|'.mb_strtolower($serial)] = true;

            $validRows[] = [
                '_row' => $excelRowNumber,
                '_subcategory_name' => $subcategory->name,
                '_room_name' => $room->name,
                '_unit_name' => $room->unit->name,
                'inventory_code' => $inventoryCode !== '' ? $inventoryCode : null,
                'name' => $name,
                'subcategory_id' => $subcategory->id,
                'bmd_code_id' => $bmdCode->id,
                'brand_id' => $brand->id,
                'model' => $model,
                'serial_number' => $serial,
                'room_id' => $room->id,
                'unit_id' => $room->unit_id,
                'acquisition_date' => $acqDate->toDateString(),
                'acquisition_value' => $acqValue,
                'residual_value' => $residualValue,
                'useful_life_months' => $usefulLife,
                'funding_source_id' => $funding->id,
                'contract_number' => trim((string) ($raw['nomor_kontrak'] ?? '')) ?: null,
                'vendor_id' => $vendor?->id,
                'warranty_starts_on' => $warrantyStart?->toDateString(),
                'warranty_ends_on' => $warrantyEnd?->toDateString(),
                'permit_number' => trim((string) ($raw['nomor_izin_edar'] ?? '')) ?: null,
                'risk_class' => trim((string) ($raw['kelas_risiko'] ?? '')) ?: null,
                'requires_calibration' => $requiresCalibration,
                'manufacture_year' => $manufactureYear,
            ];
        }

        return [
            'total_rows' => $totalRows,
            'valid_rows' => $validRows,
            'errors' => $errors,
        ];
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (is_numeric($value)) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value), 'Asia/Jakarta');
            } catch (Throwable) {
                return null;
            }
        }

        $str = trim((string) $value);

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $str, 'Asia/Jakarta');
                if ($parsed !== false && $parsed->format($format) === $str) {
                    return $parsed;
                }
            } catch (Throwable) {
                // try next format
            }
        }

        return null;
    }

    private function parseNumeric(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }

        // Remove common currency formatting if someone pasted it
        $cleaned = str_replace(['Rp', 'rp', ' '], '', $str);

        if (is_numeric($cleaned)) {
            return (float) $cleaned;
        }

        return null;
    }
}
