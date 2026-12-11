<?php

namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\SlaService;
use App\Services\TicketService;
use App\Support\Settings;
use Illuminate\Console\Command;

class AutoCloseTicketsCommand extends Command
{
    protected $signature = 'tickets:auto-close';

    protected $description = 'Tutup otomatis tiket berstatus Selesai yang melewati batas hari kerja konfirmasi.';

    public function handle(TicketService $ticketService, SlaService $slaService): int
    {
        $maxWorkdays = max(1, (int) Settings::get('ticket.auto_close_workdays', 3));
        $now = now('Asia/Jakarta');

        $candidates = Ticket::query()
            ->where('status', TicketStatus::SELESAI->value)
            ->whereNotNull('completed_at')
            ->get();

        $closed = 0;

        foreach ($candidates as $ticket) {
            $elapsed = $slaService->countWorkdaysElapsed($ticket->completed_at, $now);

            if ($elapsed >= $maxWorkdays) {
                $ticketService->confirm($ticket, null);
                $closed++;
            }
        }

        $this->info(sprintf('Menutup otomatis %d tiket.', $closed));

        return self::SUCCESS;
    }
}
