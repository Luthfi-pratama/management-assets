<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Typed access to the `settings` table with defaults from ARCHITECTURE §6.
 *
 * Values are cached as one array and the cache is flushed on every write.
 */
class Settings
{
    private const CACHE_KEY = 'settings.values';

    /**
     * Every configurable key: group, label, input type, default and validation rules.
     *
     * @return array<string, array{group: string, label: string, type: string, default: mixed, help?: string, options?: array<string, string>}>
     */
    public static function definitions(): array
    {
        return [
            'organization.name' => [
                'group' => 'Instansi',
                'label' => 'Nama rumah sakit',
                'type' => 'string',
                'default' => 'RSUD',
                'help' => 'Dipakai pada kop laporan, berita acara, dan label QR.',
            ],
            'organization.address' => [
                'group' => 'Instansi',
                'label' => 'Alamat rumah sakit',
                'type' => 'string',
                'default' => '',
            ],
            'approval.management_threshold' => [
                'group' => 'Persetujuan',
                'label' => 'Ambang nilai persetujuan Manajemen (Rp)',
                'type' => 'money',
                'default' => 100_000_000,
                'help' => 'Mutasi/penghapusan dengan nilai perolehan ≥ ambang ini wajib disetujui Manajemen setelah Pejabat.',
            ],
            'approval.reminder_after_workdays' => [
                'group' => 'Persetujuan',
                'label' => 'Kirim pengingat setelah (hari kerja)',
                'type' => 'integer',
                'default' => 3,
            ],
            'maintenance.warning_days' => [
                'group' => 'Pemeliharaan',
                'label' => 'Peringatan jatuh tempo PM/kalibrasi (H-…)',
                'type' => 'integer_list',
                'default' => [30, 7],
                'help' => 'Pisahkan dengan koma, mis. 30, 7.',
            ],
            'warranty.warning_days' => [
                'group' => 'Pemeliharaan',
                'label' => 'Peringatan garansi/kontrak berakhir (hari)',
                'type' => 'integer',
                'default' => 60,
            ],
            'ticket.sla' => [
                'group' => 'Tiket & SLA',
                'label' => 'Target SLA per urgensi',
                'type' => 'sla',
                'default' => [
                    'KRITIS' => ['response_min' => 30, 'resolve_hours' => 24],
                    'TINGGI' => ['response_min' => 120, 'resolve_hours' => 72],
                    'SEDANG' => ['response_min' => 480, 'resolve_hours' => 120],
                    'RENDAH' => ['response_min' => 1440, 'resolve_hours' => 240],
                ],
            ],
            'ticket.auto_close_workdays' => [
                'group' => 'Tiket & SLA',
                'label' => 'Tutup otomatis tiket selesai setelah (hari kerja)',
                'type' => 'integer',
                'default' => 3,
            ],
            'ticket.reopen_days' => [
                'group' => 'Tiket & SLA',
                'label' => 'Batas membuka kembali tiket (hari)',
                'type' => 'integer',
                'default' => 7,
            ],
            'asset.inventory_code_format' => [
                'group' => 'Aset',
                'label' => 'Format kode inventaris',
                'type' => 'string',
                'default' => '{CAT}-{YYYY}-{SEQ:5}',
                'help' => 'Token: {CAT} prefix kategori, {YYYY} tahun, {SEQ:n} nomor urut n digit.',
            ],
            'asset.capitalization_threshold' => [
                'group' => 'Aset',
                'label' => 'Batas kapitalisasi (Rp)',
                'type' => 'money',
                'default' => 1_000_000,
                'help' => 'Aset di bawah nilai ini dicatat ekstrakomptabel. Konfirmasi dengan bagian keuangan.',
            ],
            'depreciation.period' => [
                'group' => 'Aset',
                'label' => 'Periode penyusutan',
                'type' => 'enum',
                'default' => 'MONTHLY',
                'options' => ['MONTHLY' => 'Bulanan', 'SEMESTER' => 'Semesteran', 'YEARLY' => 'Tahunan'],
                'help' => 'Konfirmasi dengan bagian keuangan.',
            ],
            'depreciation.start' => [
                'group' => 'Aset',
                'label' => 'Mulai penyusutan aset baru',
                'type' => 'enum',
                'default' => 'NEXT_MONTH',
                'options' => ['NEXT_MONTH' => 'Bulan berikutnya', 'SAME_MONTH' => 'Bulan yang sama'],
            ],
            'work_hours' => [
                'group' => 'Jam Kerja',
                'label' => 'Jam kerja',
                'type' => 'work_hours',
                'default' => ['start' => '07:30', 'end' => '16:00', 'days' => [1, 2, 3, 4, 5]],
            ],
            'security.max_login_attempts' => [
                'group' => 'Keamanan',
                'label' => 'Batas gagal login sebelum dikunci',
                'type' => 'integer',
                'default' => 5,
            ],
            'security.lockout_minutes' => [
                'group' => 'Keamanan',
                'label' => 'Lama penguncian akun (menit)',
                'type' => 'integer',
                'default' => 15,
            ],
        ];
    }

    /**
     * Validation rules for one key, used by the settings form request.
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(string $key): array
    {
        $type = self::definition($key)['type'];

        return match ($type) {
            'string' => [$key => ['nullable', 'string', 'max:255']],
            'integer' => [$key => ['required', 'integer', 'min:1', 'max:100000']],
            'money' => [$key => ['required', 'integer', 'min:0']],
            'integer_list' => [$key => ['required', 'array', 'min:1', 'max:5'], "{$key}.*" => ['integer', 'min:1', 'max:365', 'distinct']],
            'enum' => [$key => ['required', 'in:'.implode(',', array_keys(self::definition($key)['options'] ?? []))]],
            'sla' => collect(['KRITIS', 'TINGGI', 'SEDANG', 'RENDAH'])
                ->flatMap(fn (string $urgency) => [
                    "{$key}.{$urgency}.response_min" => ['required', 'integer', 'min:1', 'max:10080'],
                    "{$key}.{$urgency}.resolve_hours" => ['required', 'integer', 'min:1', 'max:2160'],
                ])->all() + [$key => ['required', 'array']],
            'work_hours' => [
                $key => ['required', 'array'],
                "{$key}.start" => ['required', 'date_format:H:i'],
                "{$key}.end" => ['required', 'date_format:H:i', "after:{$key}.start"],
                "{$key}.days" => ['required', 'array', 'min:1'],
                "{$key}.days.*" => ['integer', 'between:1,7', 'distinct'],
            ],
            default => throw new InvalidArgumentException("Unknown setting type [{$type}]."),
        };
    }

    public static function get(string $key): mixed
    {
        $values = Cache::rememberForever(
            self::CACHE_KEY,
            fn () => Setting::query()->pluck('value', 'key')->all(),
        );

        return array_key_exists($key, $values) ? $values[$key] : self::definition($key)['default'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return collect(self::definitions())
            ->mapWithKeys(fn (array $definition, string $key) => [$key => self::get($key)])
            ->all();
    }

    public static function set(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => self::normalize($key, $value)]);

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Casts a (form) value to the setting's declared type, so numbers are stored as integers.
     */
    public static function normalize(string $key, mixed $value): mixed
    {
        $toInts = fn (mixed $items): array => array_values(array_map('intval', (array) $items));

        return match (self::definition($key)['type']) {
            'string', 'enum' => (string) ($value ?? ''),
            'integer', 'money' => (int) $value,
            'integer_list' => $toInts($value),
            'sla' => collect((array) $value)
                ->map(fn (array $target) => ['response_min' => (int) $target['response_min'], 'resolve_hours' => (int) $target['resolve_hours']])
                ->all(),
            'work_hours' => ['start' => (string) $value['start'], 'end' => (string) $value['end'], 'days' => $toInts($value['days'])],
            default => $value,
        };
    }

    /**
     * @return array{group: string, label: string, type: string, default: mixed, help?: string, options?: array<string, string>}
     */
    private static function definition(string $key): array
    {
        return self::definitions()[$key]
            ?? throw new InvalidArgumentException("Unknown setting [{$key}].");
    }
}
