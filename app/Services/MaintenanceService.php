<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Enums\MaintenanceResult;
use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use App\Enums\TicketUsability;
use App\Enums\Urgency;
use App\Models\Asset;
use App\Models\Attachment;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MaintenanceService
{
    public function __construct(
        private readonly AssetStatusService $assetStatusService,
        private readonly TicketService $ticketService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSchedule(array $data): MaintenanceSchedule
    {
        $asset = Asset::query()->findOrFail((int) $data['asset_id']);
        $type = $data['type'] instanceof MaintenanceType
            ? $data['type']
            : MaintenanceType::from((string) $data['type']);

        $existing = MaintenanceSchedule::query()
            ->where('asset_id', $asset->id)
            ->where('type', $type->value)
            ->first();

        if ($existing !== null && $existing->is_active) {
            throw ValidationException::withMessages([
                'type' => sprintf('Aset ini sudah memiliki jadwal aktif untuk %s.', $type->label()),
            ]);
        }

        $attributes = [
            'interval_months' => (int) $data['interval_months'],
            'next_due_on' => (string) $data['next_due_on'],
            'planned_executor' => $data['planned_executor'] ?? PlannedExecutor::INTERNAL->value,
            'vendor_id' => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
            'checklist_template_id' => ! empty($data['checklist_template_id']) ? (int) $data['checklist_template_id'] : null,
            'is_active' => true,
        ];

        if ($existing !== null) {
            $existing->fill($attributes)->save();

            return $existing->fresh();
        }

        return MaintenanceSchedule::query()->create([
            'asset_id' => $asset->id,
            'type' => $type,
            ...$attributes,
        ]);
    }

    /**
     * @param  list<int>  $assetIds
     * @param  array<string, mixed>  $data
     */
    public function bulkCreateSchedules(array $assetIds, array $data): int
    {
        $created = 0;

        DB::transaction(function () use ($assetIds, $data, &$created): void {
            foreach (array_unique($assetIds) as $assetId) {
                $type = $data['type'] instanceof MaintenanceType
                    ? $data['type']
                    : MaintenanceType::from((string) $data['type']);

                $existing = MaintenanceSchedule::query()
                    ->where('asset_id', $assetId)
                    ->where('type', $type->value)
                    ->first();

                if ($existing !== null && $existing->is_active) {
                    continue;
                }

                $this->createSchedule([
                    ...$data,
                    'asset_id' => $assetId,
                ]);
                $created++;
            }
        });

        return $created;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSchedule(MaintenanceSchedule $schedule, array $data): MaintenanceSchedule
    {
        $schedule->fill([
            'interval_months' => (int) ($data['interval_months'] ?? $schedule->interval_months),
            'next_due_on' => $data['next_due_on'] ?? $schedule->next_due_on?->format('Y-m-d'),
            'planned_executor' => $data['planned_executor'] ?? $schedule->planned_executor,
            'vendor_id' => array_key_exists('vendor_id', $data) ? ($data['vendor_id'] ?: null) : $schedule->vendor_id,
            'checklist_template_id' => array_key_exists('checklist_template_id', $data) ? ($data['checklist_template_id'] ?: null) : $schedule->checklist_template_id,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $schedule->is_active,
        ])->save();

        return $schedule->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordExecution(User $technician, array $data, ?UploadedFile $certificate = null): MaintenanceRecord
    {
        $asset = Asset::query()->with('subcategory')->findOrFail((int) $data['asset_id']);
        $type = $data['type'] instanceof MaintenanceType
            ? $data['type']
            : MaintenanceType::from((string) $data['type']);

        $result = $data['result'] instanceof MaintenanceResult
            ? $data['result']
            : MaintenanceResult::from((string) $data['result']);

        $schedule = null;
        if (! empty($data['schedule_id'])) {
            $schedule = MaintenanceSchedule::query()->findOrFail((int) $data['schedule_id']);
        } else {
            $schedule = MaintenanceSchedule::query()
                ->where('asset_id', $asset->id)
                ->where('type', $type->value)
                ->where('is_active', true)
                ->first();
        }

        if ($type === MaintenanceType::KALIBRASI && $certificate === null) {
            throw ValidationException::withMessages([
                'certificate' => 'Sertifikat kalibrasi wajib diunggah.',
            ]);
        }

        $performedOn = Carbon::parse((string) $data['performed_on'], 'Asia/Jakarta')->startOfDay();
        $intervalMonths = $schedule?->interval_months
            ?? ($type === MaintenanceType::KALIBRASI
                ? ($asset->subcategory?->calibration_interval_months ?: 12)
                : ($asset->subcategory?->pm_interval_months ?: 6));

        $autoNextDue = $type === MaintenanceType::KALIBRASI && ! empty($data['certificate_valid_until'])
            ? Carbon::parse((string) $data['certificate_valid_until'], 'Asia/Jakarta')->toDateString()
            : $performedOn->copy()->addMonthsNoOverflow($intervalMonths)->toDateString();

        $nextDueOn = ! empty($data['next_due_on'])
            ? Carbon::parse((string) $data['next_due_on'], 'Asia/Jakarta')->toDateString()
            : $autoNextDue;

        $overrideReason = trim((string) ($data['next_due_override_reason'] ?? ''));
        if ($nextDueOn !== $autoNextDue && $overrideReason === '') {
            throw ValidationException::withMessages([
                'next_due_override_reason' => 'Alasan wajib diisi bila tanggal jatuh tempo berikutnya diubah manual.',
            ]);
        }

        return DB::transaction(function () use (
            $technician,
            $asset,
            $schedule,
            $type,
            $result,
            $data,
            $performedOn,
            $nextDueOn,
            $overrideReason,
            $certificate,
        ): MaintenanceRecord {
            $record = MaintenanceRecord::query()->create([
                'schedule_id' => $schedule?->id,
                'asset_id' => $asset->id,
                'type' => $type,
                'performed_on' => $performedOn->toDateString(),
                'executor_type' => $data['executor_type'],
                'executor_name' => trim((string) $data['executor_name']),
                'vendor_id' => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
                'result' => $result,
                'certificate_number' => $data['certificate_number'] ?? null,
                'certificate_valid_until' => $data['certificate_valid_until'] ?? null,
                'checklist_answers' => $data['checklist_answers'] ?? null,
                'cost' => $data['cost'] ?? 0,
                'notes' => $data['notes'] ?? null,
                'next_due_on' => $nextDueOn,
                'next_due_override_reason' => $overrideReason !== '' ? $overrideReason : null,
                'performed_by' => $technician->id,
            ]);

            if ($certificate !== null) {
                $path = $certificate->store("attachments/maintenance/{$record->id}", 'local');
                Attachment::query()->create([
                    'attachable_type' => $record->getMorphClass(),
                    'attachable_id' => $record->id,
                    'category' => AttachmentCategory::SERTIFIKAT,
                    'path' => $path,
                    'original_name' => $certificate->getClientOriginalName(),
                    'mime' => $certificate->getClientMimeType() ?: 'application/octet-stream',
                    'size' => $certificate->getSize() ?: 0,
                    'uploaded_by' => $technician->id,
                ]);
            }

            if ($schedule !== null) {
                $schedule->forceFill([
                    'next_due_on' => $nextDueOn,
                    'last_notified_on' => null,
                ])->save();
            }

            if ($result === MaintenanceResult::TIDAK_LULUS) {
                if ($asset->status === AssetStatus::SIAP_PAKAI) {
                    $this->assetStatusService->transition(
                        $asset,
                        AssetStatus::TIDAK_LAIK_PAKAI,
                        $technician,
                        sprintf('Hasil %s Tidak Lulus pada %s.', $type->label(), $performedOn->format('d/m/Y')),
                        $record,
                    );
                }

                $ticket = $this->ticketService->create($asset->fresh(), $technician, [
                    'urgency' => Urgency::TINGGI,
                    'usability' => TicketUsability::TIDAK,
                    'symptom' => sprintf(
                        'Temuan hasil %s Tidak Lulus (%s): %s',
                        $type->label(),
                        $performedOn->format('d/m/Y'),
                        trim((string) ($data['notes'] ?? 'Perlu perbaikan lanjut.')),
                    ),
                    'force' => true,
                ]);

                $record->forceFill(['generated_ticket_id' => $ticket->id])->save();
            } elseif ($asset->status === AssetStatus::TIDAK_LAIK_PAKAI) {
                $this->assetStatusService->transition(
                    $asset,
                    AssetStatus::SIAP_PAKAI,
                    $technician,
                    sprintf('Hasil %s %s pada %s.', $type->label(), $result->label(), $performedOn->format('d/m/Y')),
                    $record,
                );
            }

            return $record->fresh();
        });
    }
}
