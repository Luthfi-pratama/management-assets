<?php

namespace App\Services;

use App\Enums\ApprovalDecision;
use App\Enums\ApprovalStep;
use App\Events\ApprovalCompleted;
use App\Exceptions\SelfApprovalNotAllowed;
use App\Models\Approval;
use App\Models\Delegation;
use App\Models\Disposal;
use App\Models\Mutation;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovalService
{
    /**
     * Create sequential approval steps for an approvable model.
     *
     * @return Collection<int, Approval>
     */
    public function createSteps(Model $approvable, int|float $value): Collection
    {
        $threshold = (float) Settings::get('approval.management_threshold', 100_000_000);
        $requiresManagement = (float) $value >= $threshold;

        $steps = collect();

        $steps->push(Approval::query()->create([
            'approvable_type' => $approvable->getMorphClass(),
            'approvable_id' => $approvable->getKey(),
            'step' => ApprovalStep::PEJABAT,
            'sequence' => 1,
            'decision' => ApprovalDecision::MENUNGGU,
        ]));

        if ($requiresManagement) {
            $steps->push(Approval::query()->create([
                'approvable_type' => $approvable->getMorphClass(),
                'approvable_id' => $approvable->getKey(),
                'step' => ApprovalStep::MANAJEMEN,
                'sequence' => 2,
                'decision' => ApprovalDecision::MENUNGGU,
            ]));
        }

        return $steps;
    }

    /**
     * Determine whether $user can decide on $step and whether it is via delegation.
     *
     * @return array{allowed: bool, on_behalf_of_id: int|null, message: string|null}
     */
    public function checkEligibility(Approval $step, User $user): array
    {
        if ($step->decision !== ApprovalDecision::MENUNGGU) {
            return ['allowed' => false, 'on_behalf_of_id' => null, 'message' => 'Langkah persetujuan ini sudah diputuskan.'];
        }

        $lowestPending = Approval::query()
            ->where('approvable_type', $step->approvable_type)
            ->where('approvable_id', $step->approvable_id)
            ->where('decision', ApprovalDecision::MENUNGGU->value)
            ->orderBy('sequence')
            ->first();

        if ($lowestPending === null || (int) $lowestPending->id !== (int) $step->id) {
            return ['allowed' => false, 'on_behalf_of_id' => null, 'message' => 'Langkah persetujuan sebelumnya belum disetujui.'];
        }

        $approvable = $step->approvable;
        $requesterId = $this->resolveRequesterId($approvable);
        if ($requesterId !== null && $requesterId === (int) $user->id) {
            throw new SelfApprovalNotAllowed('Pengaju tidak diperbolehkan menyetujui atau menolak pengajuannya sendiri.');
        }

        $requiredPermission = $this->requiredPermissionFor($approvable);
        if ($requiredPermission !== null && ! $user->can($requiredPermission)) {
            return ['allowed' => false, 'on_behalf_of_id' => null, 'message' => 'Anda tidak memiliki izin persetujuan untuk modul ini.'];
        }

        $requiredRole = $step->step->requiredRole();

        if ($user->hasRole($requiredRole)) {
            return ['allowed' => true, 'on_behalf_of_id' => null, 'message' => null];
        }

        $today = now('Asia/Jakarta')->toDateString();
        $delegation = Delegation::query()
            ->with('delegator')
            ->where('delegate_id', $user->id)
            ->where('is_active', true)
            ->whereDate('starts_on', '<=', $today)
            ->whereDate('ends_on', '>=', $today)
            ->get()
            ->first(fn (Delegation $d): bool => $d->delegator !== null
                && $d->delegator->is_active
                && $d->delegator->hasRole($requiredRole)
                && ($requesterId === null || (int) $d->delegator_id !== $requesterId));

        if ($delegation !== null) {
            return ['allowed' => true, 'on_behalf_of_id' => (int) $delegation->delegator_id, 'message' => null];
        }

        return [
            'allowed' => false,
            'on_behalf_of_id' => null,
            'message' => sprintf('Langkah ini hanya dapat diputuskan oleh %s atau delegasi aktifnya.', $step->step->label()),
        ];
    }

    public function decide(Approval $step, User $user, bool $approve, ?string $reason = null): Approval
    {
        $eligibility = $this->checkEligibility($step, $user);

        if (! $eligibility['allowed']) {
            throw ValidationException::withMessages([
                'decision' => $eligibility['message'] ?? 'Anda tidak berhak memutuskan langkah persetujuan ini.',
            ]);
        }

        $trimmedReason = trim((string) $reason);
        if (! $approve && mb_strlen($trimmedReason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penolakan wajib diisi minimal 10 karakter.',
            ]);
        }

        return DB::transaction(function () use ($step, $user, $approve, $trimmedReason, $eligibility): Approval {
            $step->forceFill([
                'approver_id' => $user->id,
                'on_behalf_of_id' => $eligibility['on_behalf_of_id'],
                'decision' => $approve ? ApprovalDecision::DISETUJUI : ApprovalDecision::DITOLAK,
                'reason' => $trimmedReason !== '' ? $trimmedReason : null,
                'decided_at' => now(),
            ])->save();

            $approvable = $step->approvable()->first();

            if (! $approve) {
                if ($approvable !== null && method_exists($approvable, 'handleApprovalRejected')) {
                    $approvable->handleApprovalRejected($user, $trimmedReason);
                }
            } else {
                $hasRemaining = Approval::query()
                    ->where('approvable_type', $step->approvable_type)
                    ->where('approvable_id', $step->approvable_id)
                    ->where('decision', ApprovalDecision::MENUNGGU->value)
                    ->exists();

                if (! $hasRemaining && $approvable !== null) {
                    if (method_exists($approvable, 'handleApprovalCompleted')) {
                        $approvable->handleApprovalCompleted($user);
                    }
                    ApprovalCompleted::dispatch($approvable, $user);
                }
            }

            return $step->fresh();
        });
    }

    private function resolveRequesterId(?Model $approvable): ?int
    {
        if ($approvable === null) {
            return null;
        }

        if (isset($approvable->requested_by)) {
            return (int) $approvable->requested_by;
        }

        if (isset($approvable->proposed_by)) {
            return (int) $approvable->proposed_by;
        }

        return null;
    }

    private function requiredPermissionFor(?Model $approvable): ?string
    {
        if ($approvable instanceof Mutation) {
            return 'mutation.approve';
        }

        if (class_exists(Disposal::class) && $approvable instanceof Disposal) {
            return 'disposal.approve';
        }

        return null;
    }
}
