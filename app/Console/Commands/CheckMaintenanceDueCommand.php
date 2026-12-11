<?php

namespace App\Console\Commands;

use App\Enums\AssetStatus;
use App\Enums\MaintenanceType;
use App\Models\MaintenanceSchedule;
use App\Services\AssetStatusService;
use App\Services\NotificationDispatcher;
use App\Support\Settings;
use Illuminate\Console\Command;

class CheckMaintenanceDueCommand extends Command
{
    protected $signature = 'maintenance:check-due';

    protected $description = 'Periksa jadwal PM & kalibrasi jatuh tempo, kirim pengingat H-30/H-7, dan tandai alat wajib kalibrasi yang kedaluwarsa.';

    public function handle(AssetStatusService $assetStatusService): int
    {
        $today = now('Asia/Jakarta')->startOfDay();
        $warningDays = array_values(array_map('intval', Settings::get('maintenance.warning_days', [30, 7])));
        $maxWarning = $warningDays !== [] ? max($warningDays) : 30;

        $schedules = MaintenanceSchedule::query()
            ->with(['asset.subcategory', 'asset.unit'])
            ->where('is_active', true)
            ->whereHas('asset', function ($q): void {
                $q->whereNull('cancelled_at')
                    ->where('status', '!=', AssetStatus::DIHAPUSKAN->value);
            })
            ->whereDate('next_due_on', '<=', $today->copy()->addDays($maxWarning)->toDateString())
            ->get();

        $admins = NotificationDispatcher::usersWithRole('ADMIN_ASET');
        $transitionedCount = 0;
        $notifiedCount = 0;

        foreach ($schedules as $schedule) {
            $asset = $schedule->asset;
            if (! $asset || ! $schedule->next_due_on) {
                continue;
            }

            $due = $schedule->next_due_on->copy()->startOfDay();
            $daysDiff = (int) $today->diffInDays($due, false);

            // Transition overdue required calibration assets from SIAP_PAKAI to TIDAK_LAIK_PAKAI
            if (
                $daysDiff < 0
                && $schedule->type === MaintenanceType::KALIBRASI
                && $asset->requires_calibration
                && $asset->status === AssetStatus::SIAP_PAKAI
            ) {
                $assetStatusService->transition(
                    $asset,
                    AssetStatus::TIDAK_LAIK_PAKAI,
                    null,
                    'Kalibrasi kedaluwarsa',
                    $schedule,
                );
                $transitionedCount++;
            }

            // Idempotent daily notification check
            if ($schedule->last_notified_on !== null && $schedule->last_notified_on->isSameDay($today)) {
                continue;
            }

            $shouldNotify = $daysDiff < 0 || in_array($daysDiff, $warningDays, true);
            if (! $shouldNotify) {
                continue;
            }

            $field = $asset->subcategory?->technician_field;
            $techs = $field ? NotificationDispatcher::techniciansOf($field) : collect();
            $unitHeads = $asset->unit_id ? NotificationDispatcher::unitHeads($asset->unit_id) : collect();
            $recipients = $techs->merge($admins)->merge($unitHeads)->unique('id');

            $isOverdue = $daysDiff < 0;
            $title = $isOverdue
                ? sprintf('%s Kedaluwarsa', $schedule->type->label())
                : sprintf('Pengingat %s (H-%d)', $schedule->type->label(), $daysDiff);

            $body = $isOverdue
                ? sprintf('%s (%s — %s) melewati jatuh tempo %s.', $asset->name, $asset->inventory_code, $asset->unit?->name ?? '-', $due->format('d/m/Y'))
                : sprintf('%s (%s — %s) jatuh tempo pada %s.', $asset->name, $asset->inventory_code, $asset->unit?->name ?? '-', $due->format('d/m/Y'));

            NotificationDispatcher::send($recipients, 'maintenance.due', [
                'title' => $title,
                'body' => $body,
                'url' => route('maintenance.index', ['tab' => 'due'], false),
                'icon' => 'CalendarCheck',
                'variant' => $isOverdue ? 'danger' : 'warning',
            ]);

            $schedule->forceFill(['last_notified_on' => $today->toDateString()])->save();
            $notifiedCount++;
        }

        $this->info(sprintf('Selesai: %d aset ditandai tidak laik, %d notifikasi jadwal dikirim.', $transitionedCount, $notifiedCount));

        return self::SUCCESS;
    }
}
