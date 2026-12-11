<?php

namespace App\Console\Commands;

use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Services\NotificationDispatcher;
use Illuminate\Console\Command;

class CheckOverdueLoansCommand extends Command
{
    protected $signature = 'loans:check-overdue';

    protected $description = 'Periksa peminjaman aktif yang melewati tanggal pengembalian dan kirim notifikasi pengingat.';

    public function handle(): int
    {
        $todayStr = now('Asia/Jakarta')->toDateString();

        $overdueLoans = Loan::query()
            ->with(['asset', 'requester', 'ownerUnit', 'borrowerUnit'])
            ->where('status', LoanStatus::DIPINJAM->value)
            ->whereDate('due_on', '<', $todayStr)
            ->where(function ($q) use ($todayStr): void {
                $q->whereNull('last_overdue_reminded_on')
                    ->orWhereDate('last_overdue_reminded_on', '!=', $todayStr);
            })
            ->get();

        foreach ($overdueLoans as $loan) {
            $recipients = collect([$loan->requester])
                ->merge(NotificationDispatcher::unitHeads($loan->borrower_unit_id))
                ->merge(NotificationDispatcher::unitHeads($loan->owner_unit_id))
                ->filter()
                ->unique('id');

            NotificationDispatcher::send($recipients, 'loan.overdue', [
                'title' => 'Peminjaman Lewat Tanggal Kembali',
                'body' => sprintf(
                    'Peminjaman %s (%s) melewati batas kembali %s.',
                    $loan->number,
                    $loan->asset?->name ?? '-',
                    $loan->due_on?->format('d/m/Y') ?? '-',
                ),
                'url' => route('loans.show', $loan->id, false),
                'icon' => 'ArrowLeftRight',
                'variant' => 'danger',
            ]);

            $loan->forceFill(['last_overdue_reminded_on' => $todayStr])->save();
        }

        $this->info(sprintf('Mengirim pengingat untuk %d peminjaman lewat tanggal.', $overdueLoans->count()));

        return self::SUCCESS;
    }
}
