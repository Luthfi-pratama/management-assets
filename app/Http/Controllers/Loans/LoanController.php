<?php

namespace App\Http\Controllers\Loans;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Loan;
use App\Models\Room;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function __construct(
        private readonly LoanService $loanService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Loan::class);

        $user = $request->user();
        $tab = (string) $request->string('tab', 'borrowed');
        $search = trim((string) $request->string('search', ''));
        $unitIds = array_map('intval', $user->units()->pluck('units.id')->all());
        $todayStr = now('Asia/Jakarta')->toDateString();

        $query = Loan::query()
            ->visibleTo($user)
            ->with(['asset', 'ownerUnit', 'borrowerUnit', 'borrowerRoom', 'requester']);

        if ($tab === 'borrowed' && $unitIds !== []) {
            $query->whereIn('borrower_unit_id', $unitIds);
        } elseif ($tab === 'incoming' && $unitIds !== []) {
            $query->whereIn('owner_unit_id', $unitIds);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($aq) => $aq->where('name', 'like', "%{$search}%")->orWhere('inventory_code', 'like', "%{$search}%"));
            });
        }

        $paginator = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Loan $l) => [
                'id' => $l->id,
                'number' => $l->number,
                'asset_id' => $l->asset_id,
                'asset_code' => $l->asset?->inventory_code,
                'asset_name' => $l->asset?->name,
                'owner_unit_name' => $l->ownerUnit?->name,
                'borrower_unit_name' => $l->borrowerUnit?->name,
                'borrower_room_name' => $l->borrowerRoom?->name,
                'starts_on' => $l->starts_on?->format('Y-m-d'),
                'due_on' => $l->due_on?->format('Y-m-d'),
                'status' => $l->status->value,
                'status_label' => $l->status->label(),
                'is_overdue' => $l->status === LoanStatus::DIPINJAM && $l->due_on !== null && $l->due_on->format('Y-m-d') < $todayStr,
            ]);

        return Inertia::render('Loans/Index', [
            'loans' => $paginator,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
            ],
            'can' => [
                'request' => $user->can('request', [Loan::class, null]),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('request', [Loan::class, null]);

        $user = $request->user();
        $userUnitIds = array_map('intval', $user->units()->pluck('units.id')->all());

        // Assets available for borrowing from OTHER units
        $assets = Asset::query()
            ->with(['unit', 'room'])
            ->whereNull('cancelled_at')
            ->where('status', AssetStatus::SIAP_PAKAI->value)
            ->when($userUnitIds !== [], fn ($q) => $q->whereNotIn('unit_id', $userUnitIds))
            ->orderBy('name')
            ->get()
            ->map(fn (Asset $a) => [
                'id' => $a->id,
                'inventory_code' => $a->inventory_code,
                'name' => $a->name,
                'unit_name' => $a->unit?->name,
                'room_name' => $a->room?->name,
            ])
            ->values();

        $borrowerRooms = Room::query()
            ->with('unit')
            ->where('is_active', true)
            ->when($userUnitIds !== [], fn ($q) => $q->whereIn('unit_id', $userUnitIds))
            ->orderBy('name')
            ->get()
            ->map(fn (Room $r) => [
                'value' => (string) $r->id,
                'label' => "{$r->name} ({$r->unit?->name})",
            ])
            ->values();

        return Inertia::render('Loans/Create', [
            'assets' => $assets,
            'borrowerRooms' => $borrowerRooms,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'borrower_room_id' => ['required', 'integer', 'exists:rooms,id'],
            'starts_on' => ['required', 'date'],
            'due_on' => ['required', 'date', 'after:starts_on'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [], [
            'asset_id' => 'Aset',
            'borrower_room_id' => 'Ruangan peminjam',
            'starts_on' => 'Tanggal mulai',
            'due_on' => 'Tanggal kembali',
            'reason' => 'Keperluan peminjaman',
        ]);

        $asset = Asset::query()->findOrFail((int) $validated['asset_id']);
        Gate::authorize('request', [Loan::class, $asset]);

        $room = Room::query()->with('unit')->findOrFail((int) $validated['borrower_room_id']);

        $user = $request->user();
        if (! $user->can('asset.view_all') && ! $user->units()->where('units.id', $room->unit_id)->exists()) {
            throw ValidationException::withMessages([
                'borrower_room_id' => 'Ruangan peminjam harus berada di unit Anda.',
            ]);
        }

        $loan = $this->loanService->request($asset, $room, $request->user(), $validated);

        return redirect()
            ->route('loans.show', $loan->id)
            ->with('success', "Permintaan peminjaman {$loan->number} berhasil diajukan.");
    }

    public function show(Request $request, Loan $loan): Response
    {
        Gate::authorize('view', $loan);

        $loan->load(['asset', 'ownerUnit', 'borrowerUnit', 'borrowerRoom', 'requester', 'decider']);
        $user = $request->user();
        $todayStr = now('Asia/Jakarta')->toDateString();

        return Inertia::render('Loans/Show', [
            'loan' => [
                'id' => $loan->id,
                'number' => $loan->number,
                'status' => $loan->status->value,
                'status_label' => $loan->status->label(),
                'reason' => $loan->reason,
                'starts_on' => $loan->starts_on?->format('Y-m-d'),
                'due_on' => $loan->due_on?->format('Y-m-d'),
                'is_overdue' => $loan->status === LoanStatus::DIPINJAM && $loan->due_on !== null && $loan->due_on->format('Y-m-d') < $todayStr,
                'owner_unit_name' => $loan->ownerUnit?->name,
                'borrower_unit_name' => $loan->borrowerUnit?->name,
                'borrower_room_name' => $loan->borrowerRoom?->name,
                'requester_name' => $loan->requester?->name,
                'decider_name' => $loan->decider?->name,
                'decision_reason' => $loan->decision_reason,
                'handed_over_at' => $loan->handed_over_at?->toIso8601String(),
                'returned_at' => $loan->returned_at?->toIso8601String(),
                'return_condition' => $loan->return_condition?->value,
                'return_condition_label' => $loan->return_condition?->label(),
                'return_notes' => $loan->return_notes,
                'asset' => $loan->asset ? [
                    'id' => $loan->asset->id,
                    'inventory_code' => $loan->asset->inventory_code,
                    'name' => $loan->asset->name,
                    'status' => $loan->asset->status->value,
                ] : null,
            ],
            'conditions' => collect(AssetCondition::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values(),
            'can' => [
                'decide' => $loan->status === LoanStatus::DIAJUKAN && $user->can('decide', $loan),
                'hand_over' => $loan->status === LoanStatus::DISETUJUI && $user->can('handOver', $loan),
                'confirm_return' => $loan->status === LoanStatus::DIPINJAM && $user->can('confirmReturn', $loan),
                'cancel' => in_array($loan->status, [LoanStatus::DIAJUKAN, LoanStatus::DISETUJUI], true) && $user->can('cancel', $loan),
            ],
        ]);
    }

    public function decide(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('decide', $loan);

        $validated = $request->validate([
            'approve' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->loanService->decide($loan, $request->user(), (bool) $validated['approve'], $validated['reason'] ?? null);

        return back()->with('success', (bool) $validated['approve'] ? 'Peminjaman disetujui.' : 'Peminjaman ditolak.');
    }

    public function handOver(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('handOver', $loan);

        $this->loanService->handOver($loan, $request->user());

        return back()->with('success', 'Aset diserahkan ke unit peminjam.');
    }

    public function confirmReturn(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('confirmReturn', $loan);

        $validated = $request->validate([
            'return_condition' => ['required', Rule::enum(AssetCondition::class)],
            'return_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $condition = AssetCondition::from((string) $validated['return_condition']);
        $this->loanService->confirmReturn($loan, $request->user(), $condition, $validated['return_notes'] ?? null);

        return back()->with('success', 'Pengembalian aset dikonfirmasi dan status kembali Siap Pakai.');
    }

    public function cancel(Request $request, Loan $loan): RedirectResponse
    {
        Gate::authorize('cancel', $loan);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $this->loanService->cancel($loan, $request->user(), $validated['reason']);

        return back()->with('success', 'Peminjaman dibatalkan.');
    }
}
