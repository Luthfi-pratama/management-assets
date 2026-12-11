<?php

namespace App\Models;

use App\Enums\TechnicianField;
use App\Models\Concerns\HasAuditLog;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasAuditLog, HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'nip',
        'phone',
        'password',
        'is_active',
        'must_change_password',
        'failed_login_attempts',
        'locked_until',
        'last_login_at',
        'technician_field',
        'is_ticket_coordinator',
        'notification_preferences',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'is_ticket_coordinator' => 'boolean',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'technician_field' => TechnicianField::class,
            'notification_preferences' => 'array',
        ];
    }

    public function wantsEmailNotification(string $type): bool
    {
        $prefs = $this->notification_preferences ?? [];

        return (bool) ($prefs[$type]['email'] ?? false);
    }

    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'unit_user');
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function remainingLockoutMinutes(): int
    {
        if (! $this->isLocked()) {
            return 0;
        }

        return (int) max(1, ceil(now()->diffInSeconds($this->locked_until) / 60));
    }

    protected function auditLogName(): string
    {
        return 'user';
    }

    /**
     * Never write secrets or login bookkeeping into the audit log.
     *
     * @return list<string>
     */
    protected function auditExcept(): array
    {
        return ['password', 'remember_token', 'failed_login_attempts', 'locked_until', 'last_login_at'];
    }

    /**
     * Delegations this user has handed to others.
     */
    public function delegationsGiven(): HasMany
    {
        return $this->hasMany(Delegation::class, 'delegator_id');
    }

    /**
     * Users whose approval authority this user holds on the given date (Plt/Plh).
     *
     * @return Collection<int, User>
     */
    public function activeDelegatorsFor(?CarbonInterface $date = null): Collection
    {
        $date ??= now();

        return User::query()
            ->whereIn('id', Delegation::query()
                ->effectiveOn($date)
                ->where('delegate_id', $this->id)
                ->select('delegator_id'))
            ->where('is_active', true)
            ->get();
    }
}
