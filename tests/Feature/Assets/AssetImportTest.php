<?php

use App\Enums\AssetImportStatus;
use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\AssetImport;
use App\Models\AssetLocationHistory;
use App\Models\AssetStatusHistory;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\FundingSource;
use App\Models\Room;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

beforeEach(function () {
    $this->seed([RoleSeeder::class, MasterDataSeeder::class]);
});

function createImportSpreadsheet(array $rows): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Data Aset');

    $headers = [
        'kode_inventaris',
        'nama_aset',
        'kode_subkategori',
        'kode_bmd',
        'merek',
        'model_tipe',
        'nomor_seri',
        'kode_ruangan',
        'tanggal_perolehan',
        'nilai_perolehan',
        'kode_sumber_dana',
    ];

    $sheet->fromArray($headers, null, 'A1');
    if ($rows !== []) {
        $sheet->fromArray($rows, null, 'A2');
    }

    $tmpPath = tempnam(sys_get_temp_dir(), 'asset_import_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmpPath);

    return new UploadedFile(
        $tmpPath,
        'impor-uji.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

test('roles without asset.import cannot access import endpoints', function () {
    $auditor = userWithRole('AUDITOR');

    $this->actingAs($auditor)->get(route('assets.import.index'))->assertForbidden();
    $this->actingAs($auditor)->get(route('assets.import.template'))->assertForbidden();
});

test('admin aset can download multi-sheet template excel', function () {
    $admin = userWithRole('ADMIN_ASET');

    $response = $this->actingAs($admin)
        ->get(route('assets.import.template'))
        ->assertOk();

    expect($response->headers->get('content-disposition'))->toContain('template-impor-aset.xlsx');
});

test('import preview detects errors and confirm saves only valid rows as draft', function () {
    Storage::fake('local');
    $admin = userWithRole('ADMIN_ASET');

    $subCode = AssetSubcategory::query()->firstOrFail()->code;
    $bmdCode = BmdCode::query()->firstOrFail()->code;
    $brandName = Brand::query()->firstOrFail()->name;
    $roomCode = Room::query()->firstOrFail()->code;
    $fundingCode = FundingSource::query()->firstOrFail()->code;

    $file = createImportSpreadsheet([
        // 3 valid rows
        ['', 'Monitor ICU 1', $subCode, $bmdCode, $brandName, 'MP50', 'IMP-SN-001', $roomCode, '2026-01-10', 25000000, $fundingCode],
        ['', 'Monitor ICU 2', $subCode, $bmdCode, $brandName, 'MP50', 'IMP-SN-002', $roomCode, '2026-01-11', 25000000, $fundingCode],
        ['MED-2026-88001', 'Monitor ICU 3', $subCode, $bmdCode, $brandName, 'MP50', 'IMP-SN-003', $roomCode, '2026-01-12', 25000000, $fundingCode],
        // 2 invalid rows (unknown room + duplicate serial in same file & future date)
        ['', 'Monitor Salah Ruangan', $subCode, $bmdCode, $brandName, 'MP50', 'IMP-SN-004', 'RUANG-GA-ADA', '2026-01-12', 25000000, $fundingCode],
        ['', 'Monitor Duplikat & Masa Depan', $subCode, $bmdCode, $brandName, 'MP50', 'IMP-SN-001', $roomCode, now()->addDays(5)->toDateString(), 25000000, $fundingCode],
    ]);

    $this->actingAs($admin)
        ->post(route('assets.import.preview'), ['file' => $file])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Assets/Import')
            ->where('preview.total_rows', 5)
            ->where('preview.success_rows', 3)
            ->where('preview.failed_rows', 2)
            ->has('preview.errors', 2));

    // Confirm must not save before user clicks confirm
    expect(Asset::count())->toBe(0);

    $import = AssetImport::query()->latest('id')->firstOrFail();
    expect($import->status)->toBe(AssetImportStatus::PREVIEW);

    $this->actingAs($admin)
        ->post(route('assets.import.confirm', $import))
        ->assertRedirect(route('assets.import.index'))
        ->assertSessionHas('success');

    $import->refresh();
    expect($import->status)->toBe(AssetImportStatus::SELESAI)
        ->and($import->success_rows)->toBe(3)
        ->and($import->failed_rows)->toBe(2)
        ->and(Asset::count())->toBe(3)
        ->and(Asset::where('status', AssetStatus::TERDAFTAR_DRAFT)->count())->toBe(3)
        ->and(AssetStatusHistory::count())->toBe(3)
        ->and(AssetLocationHistory::count())->toBe(3);
});

test('import processes 500 rows cleanly in chunks', function () {
    Storage::fake('local');
    $admin = userWithRole('ADMIN_ASET');

    $subCode = AssetSubcategory::query()->firstOrFail()->code;
    $bmdCode = BmdCode::query()->firstOrFail()->code;
    $brandName = Brand::query()->firstOrFail()->name;
    $roomCode = Room::query()->firstOrFail()->code;
    $fundingCode = FundingSource::query()->firstOrFail()->code;

    $rows = [];
    for ($i = 1; $i <= 500; $i++) {
        $rows[] = ['', "Aset Impor Massal {$i}", $subCode, $bmdCode, $brandName, 'Tipe-X', sprintf('BULK-SN-%04d', $i), $roomCode, '2026-01-15', 5000000, $fundingCode];
    }

    $file = createImportSpreadsheet($rows);

    $this->actingAs($admin)
        ->post(route('assets.import.preview'), ['file' => $file])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('preview.total_rows', 500)
            ->where('preview.success_rows', 500)
            ->where('preview.failed_rows', 0));

    $import = AssetImport::query()->latest('id')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('assets.import.confirm', $import))
        ->assertRedirect(route('assets.import.index'));

    expect(Asset::count())->toBe(500);
});
