<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Spatie\Activitylog\Models\Activity;

class AuditLogExport implements FromCollection, WithHeadings
{
    /**
     * @param  Collection<int, Activity>  $activities
     */
    public function __construct(
        private readonly Collection $activities,
    ) {}

    public function collection(): Collection
    {
        return $this->activities->map(fn (Activity $a) => [
            $a->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?? '-',
            $a->causer?->name ?? 'Sistem',
            $a->log_name ?? '-',
            $a->event ?? '-',
            $a->description,
            $a->subject_type ? class_basename($a->subject_type)." #{$a->subject_id}" : '-',
            $a->properties?->get('ip') ?? '-',
        ]);
    }

    public function headings(): array
    {
        return ['Waktu', 'Pengguna', 'Modul', 'Peristiwa', 'Deskripsi', 'Subjek', 'IP'];
    }
}
