<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\DelegationRequest;
use App\Models\Delegation;
use App\Models\User;
use App\Policies\DelegationPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DelegationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Delegation::class);

        $user = $request->user();
        $managesAll = $user->can('user.manage');
        $today = now()->startOfDay();

        $delegations = Delegation::query()
            ->with(['delegator:id,name,username', 'delegate:id,name,username'])
            ->when(! $managesAll, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('delegator_id', $user->id)
                ->orWhere('delegate_id', $user->id)))
            ->latest('starts_on')
            ->paginate(15)
            ->through(fn (Delegation $delegation) => [
                'id' => $delegation->id,
                'delegator' => $delegation->delegator?->only(['id', 'name', 'username']),
                'delegate' => $delegation->delegate?->only(['id', 'name', 'username']),
                'starts_on' => $delegation->starts_on->toDateString(),
                'ends_on' => $delegation->ends_on->toDateString(),
                'reason' => $delegation->reason,
                'is_active' => $delegation->is_active,
                'state' => match (true) {
                    ! $delegation->is_active => 'DIBATALKAN',
                    $delegation->ends_on->lt($today) => 'BERAKHIR',
                    $delegation->starts_on->gt($today) => 'TERJADWAL',
                    default => 'BERLAKU',
                },
                'can_cancel' => $delegation->is_active && ! $delegation->ends_on->lt($today) && $user->can('update', $delegation),
            ]);

        return Inertia::render('Users/Delegations', [
            'delegations' => $delegations,
            'managesAll' => $managesAll,
            'options' => [
                'delegators' => $managesAll
                    ? User::role(DelegationPolicy::APPROVER_ROLES)->where('is_active', true)->orderBy('name')->get(['id', 'name', 'username'])
                    : [$user->only(['id', 'name', 'username'])],
                'delegates' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'username']),
            ],
        ]);
    }

    public function store(DelegationRequest $request): RedirectResponse
    {
        Delegation::query()->create([...$request->validated(), 'is_active' => true, 'created_by' => $request->user()->id]);

        return back()->with('success', 'Delegasi persetujuan berhasil dibuat.');
    }

    public function cancel(Request $request, Delegation $delegation): RedirectResponse
    {
        Gate::authorize('update', $delegation);

        $delegation->update(['is_active' => false]);

        return back()->with('success', 'Delegasi dibatalkan.');
    }
}
