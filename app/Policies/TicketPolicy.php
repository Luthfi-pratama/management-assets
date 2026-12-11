<?php

namespace App\Policies;

use App\Enums\LoanStatus;
use App\Models\Asset;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ticket.view');
    }

    public function view(User $user, Ticket $ticket): bool
    {
        if (! $user->can('ticket.view')) {
            return false;
        }

        if ($user->can('asset.view_all') || (int) $ticket->reporter_id === (int) $user->id) {
            return true;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        return in_array((int) $ticket->asset?->unit_id, array_map('intval', $unitIds), true);
    }

    public function create(User $user, ?Asset $asset = null): bool
    {
        if (! $user->can('ticket.create')) {
            return false;
        }

        if ($asset === null || $user->can('asset.view_all')) {
            return true;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        if (in_array((int) $asset->unit_id, array_map('intval', $unitIds), true)) {
            return true;
        }

        return $unitIds !== [] && $asset->loans()
            ->where('status', LoanStatus::DIPINJAM->value)
            ->whereIn('borrower_unit_id', $unitIds)
            ->exists();
    }

    public function process(User $user, Ticket $ticket): bool
    {
        if (! $user->can('ticket.process')) {
            return false;
        }

        return $user->technician_field !== null && $user->technician_field === $ticket->technician_field;
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        return $this->process($user, $ticket) && (bool) $user->is_ticket_coordinator;
    }

    public function confirm(User $user, Ticket $ticket): bool
    {
        if (! $user->can('ticket.confirm')) {
            return false;
        }

        if ($user->can('asset.view_all')) {
            return true;
        }

        $unitIds = $user->units()->pluck('units.id')->all();

        return in_array((int) $ticket->asset?->unit_id, array_map('intval', $unitIds), true);
    }

    public function reopen(User $user, Ticket $ticket): bool
    {
        if (! $user->can('ticket.create') && ! $user->can('ticket.confirm')) {
            return false;
        }

        if ((int) $ticket->reporter_id === (int) $user->id) {
            return true;
        }

        if ($user->can('ticket.confirm')) {
            return $this->confirm($user, $ticket);
        }

        return false;
    }

    public function cancel(User $user, Ticket $ticket): bool
    {
        if ((int) $ticket->reporter_id === (int) $user->id && $user->can('ticket.create')) {
            return true;
        }

        if ($this->assign($user, $ticket)) {
            return true;
        }

        return $this->confirm($user, $ticket);
    }
}
