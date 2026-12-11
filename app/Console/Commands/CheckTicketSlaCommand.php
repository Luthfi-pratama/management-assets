<?php

namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Services\NotificationDispatcher;
use Illuminate\Console\Command;

class CheckTicketSlaCommand extends Command
{
    protected $signature = 'tickets:check-sla';

    protected $description = 'Tandai tiket yang melewati SLA respons atau penyelesaian dan kirim notifikasi eskalasi.';

    public function handle(): int
    {
        $now = now();

        $breachedTickets = Ticket::query()
            ->with(['asset.unit'])
            ->where('is_sla_breached', false)
            ->whereNotIn('status', [
                TicketStatus::SELESAI->value,
                TicketStatus::DITUTUP->value,
                TicketStatus::DIBATALKAN->value,
            ])
            ->where(function ($q) use ($now): void {
                $q->where(function ($rq) use ($now): void {
                    $rq->whereNull('responded_at')
                        ->whereNotNull('response_due_at')
                        ->where('response_due_at', '<', $now);
                })->orWhere(function ($resq) use ($now): void {
                    $resq->whereNotNull('resolution_due_at')
                        ->where('resolution_due_at', '<', $now);
                });
            })
            ->get();

        if ($breachedTickets->isEmpty()) {
            $this->info('Tidak ada tiket yang melewati SLA.');

            return self::SUCCESS;
        }

        $coordinators = User::query()
            ->where('is_active', true)
            ->where('is_ticket_coordinator', true)
            ->get();

        $admins = NotificationDispatcher::usersWithRole('ADMIN_ASET');
        $recipients = $coordinators->merge($admins)->unique('id');

        foreach ($breachedTickets as $ticket) {
            $ticket->forceFill(['is_sla_breached' => true])->save();

            NotificationDispatcher::send($recipients, 'ticket.sla_breached', [
                'title' => 'Peringatan SLA Tiket Terlewati',
                'body' => sprintf(
                    'Tiket %s (%s — %s) telah melewati batas SLA.',
                    $ticket->number,
                    $ticket->asset?->name ?? '-',
                    $ticket->urgency->label(),
                ),
                'url' => route('tickets.show', $ticket->id, false),
                'icon' => 'AlertTriangle',
                'variant' => 'danger',
            ]);
        }

        $this->info(sprintf('Ditandai %d tiket melewati SLA.', $breachedTickets->count()));

        return self::SUCCESS;
    }
}
