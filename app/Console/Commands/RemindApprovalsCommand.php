<?php

namespace App\Console\Commands;

use App\Enums\ApprovalDecision;
use App\Models\Approval;
use App\Models\Delegation;
use App\Models\User;
use App\Services\NotificationDispatcher;
use App\Services\SlaService;
use App\Support\Settings;
use Illuminate\Console\Command;

class RemindApprovalsCommand extends Command
{
    protected $signature = 'approvals:remind';

    protected $description = 'Kirim pengingat untuk langkah persetujuan yang menunggu melebihi batas hari kerja.';

    public function handle(SlaService $slaService): int
    {
        $maxWorkdays = max(1, (int) Settings::get('approval.reminder_after_workdays', 3));
        $now = now('Asia/Jakarta');
        $todayStr = $now->toDateString();

        $pending = Approval::query()
            ->with('approvable')
            ->where('decision', ApprovalDecision::MENUNGGU->value)
            ->where(function ($q) use ($todayStr): void {
                $q->whereNull('last_reminded_on')
                    ->orWhereDate('last_reminded_on', '!=', $todayStr);
            })
            ->get();

        $reminded = 0;

        foreach ($pending as $step) {
            if ($step->created_at === null) {
                continue;
            }

            $elapsed = $slaService->countWorkdaysElapsed($step->created_at, $now);
            if ($elapsed < $maxWorkdays) {
                continue;
            }

            $role = $step->step->requiredRole();
            $directUsers = NotificationDispatcher::usersWithRole($role);

            $delegates = Delegation::query()
                ->with(['delegate', 'delegator'])
                ->where('is_active', true)
                ->whereDate('starts_on', '<=', $todayStr)
                ->whereDate('ends_on', '>=', $todayStr)
                ->get()
                ->filter(fn (Delegation $d): bool => $d->delegator?->hasRole($role) && $d->delegate?->is_active)
                ->map(fn (Delegation $d): ?User => $d->delegate)
                ->filter();

            $recipients = $directUsers->merge($delegates)->unique('id');
            $docNumber = $step->approvable?->number ?? ('#'.$step->approvable_id);

            NotificationDispatcher::send($recipients, 'approval.reminder', [
                'title' => 'Pengingat Persetujuan Tertunda',
                'body' => sprintf('Pengajuan %s menunggu keputusan %s (%d hari kerja).', $docNumber, $step->step->label(), $elapsed),
                'url' => route('approvals.index', [], false),
                'icon' => 'Stamp',
                'variant' => 'warning',
            ]);

            $step->forceFill(['last_reminded_on' => $todayStr])->save();
            $reminded++;
        }

        $this->info(sprintf('Mengirim pengingat untuk %d persetujuan tertunda.', $reminded));

        return self::SUCCESS;
    }
}
