<?php

namespace App\Http\Middleware;

use App\Enums\ApprovalDecision;
use App\Enums\TicketStatus;
use App\Exceptions\SelfApprovalNotAllowed;
use App\Models\Approval;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'nip' => $user->nip,
                    'phone' => $user->phone,
                    'technician_field' => $user->technician_field?->value,
                    'is_ticket_coordinator' => (bool) $user->is_ticket_coordinator,
                    'must_change_password' => (bool) $user->must_change_password,
                    'roles' => $user->getRoleNames()->values()->all(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
                    'unit_ids' => $user->units()->pluck('units.id')->values()->all(),
                    'unread_notifications_count' => $user->unreadNotifications()->count(),
                ] : null,
            ],
            'badges' => fn () => $this->resolveBadges($user),
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'temporary_password' => fn () => $request->session()->get('temporary_password'),
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function resolveBadges(?User $user): array
    {
        if (! $user) {
            return [
                'unread_tickets' => 0,
                'pending_approvals' => 0,
            ];
        }

        $ticketCount = 0;

        if ($user->hasRole('TEKNISI_PEMELIHARAAN') && $user->technician_field !== null) {
            $ticketCount = Ticket::query()
                ->where('status', TicketStatus::BARU->value)
                ->where('technician_field', $user->technician_field->value)
                ->count();
        } elseif ($user->hasAnyRole(['PENANGGUNG_JAWAB_UNIT', 'STAF_UNIT'])) {
            $unitIds = $user->units()->pluck('units.id')->all();
            if ($unitIds !== []) {
                $ticketCount = Ticket::query()
                    ->whereNotIn('status', [TicketStatus::DITUTUP->value, TicketStatus::DIBATALKAN->value])
                    ->whereHas('asset', fn ($q) => $q->whereIn('unit_id', $unitIds))
                    ->count();
            }
        }

        $pendingApprovals = 0;
        if ($user->can('mutation.approve') || $user->can('disposal.approve')) {
            $approvalService = app(ApprovalService::class);
            $pendingApprovals = Approval::query()
                ->with('approvable')
                ->where('decision', ApprovalDecision::MENUNGGU->value)
                ->get()
                ->filter(function (Approval $step) use ($user, $approvalService): bool {
                    try {
                        return $approvalService->checkEligibility($step, $user)['allowed'];
                    } catch (SelfApprovalNotAllowed) {
                        return false;
                    }
                })
                ->count();
        }

        return [
            'unread_tickets' => $ticketCount,
            'pending_approvals' => $pendingApprovals,
        ];
    }
}
