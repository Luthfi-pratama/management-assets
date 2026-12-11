<?php

namespace App\Services;

use App\Enums\TechnicianField;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class NotificationDispatcher
{
    /**
     * Send notification to one or multiple users.
     *
     * @param  iterable<User>|User  $to
     * @param  array{title: string, body: string, url?: string|null, icon?: string|null, variant?: string}  $payload
     */
    public static function send(iterable|User $to, string $type, array $payload): void
    {
        $recipients = $to instanceof User ? collect([$to]) : collect($to);

        if ($recipients->isEmpty()) {
            return;
        }

        try {
            Notification::send($recipients, new AppNotification($type, $payload));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Helper to get users with a specific role.
     *
     * @return Collection<int, User>
     */
    public static function usersWithRole(string $role): Collection
    {
        return User::role($role)->where('is_active', true)->get();
    }

    /**
     * Helper to get active technicians of a specific field.
     *
     * @return Collection<int, User>
     */
    public static function techniciansOf(TechnicianField|string $field): Collection
    {
        $fieldValue = $field instanceof TechnicianField ? $field->value : $field;

        return User::role('TEKNISI_PEMELIHARAAN')
            ->where('is_active', true)
            ->where('technician_field', $fieldValue)
            ->get();
    }

    /**
     * Helper to get unit head(s) for a specific unit.
     *
     * @return Collection<int, User>
     */
    public static function unitHeads(Unit|int $unit): Collection
    {
        $unitModel = $unit instanceof Unit ? $unit : Unit::find($unit);

        if (! $unitModel || ! $unitModel->head_user_id) {
            return collect();
        }

        $head = User::where('id', $unitModel->head_user_id)
            ->where('is_active', true)
            ->first();

        return $head ? collect([$head]) : collect();
    }
}
