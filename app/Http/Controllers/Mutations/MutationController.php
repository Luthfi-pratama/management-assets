<?php

namespace App\Http\Controllers\Mutations;

use App\Enums\AssetStatus;
use App\Enums\MutationStatus;
use App\Enums\ReasonContext;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Mutation;
use App\Models\ReasonTemplate;
use App\Models\Room;
use App\Services\MutationService;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MutationController extends Controller
{
    public function __construct(
        private readonly MutationService $mutationService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Mutation::class);

        $user = $request->user();
        $search = trim((string) $request->string('search', ''));
        $status = (string) $request->string('status', '');

        $query = Mutation::query()
            ->visibleTo($user)
            ->with(['asset', 'fromUnit', 'fromRoom', 'toUnit', 'toRoom', 'requester']);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhereHas('asset', fn ($aq) => $aq->where('name', 'like', "%{$search}%")->orWhere('inventory_code', 'like', "%{$search}%"));
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $paginator = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Mutation $m) => [
                'id' => $m->id,
                'number' => $m->number,
                'asset_id' => $m->asset_id,
                'asset_code' => $m->asset?->inventory_code,
                'asset_name' => $m->asset?->name,
                'from_label' => "{$m->fromUnit?->name} — {$m->fromRoom?->name}",
                'to_label' => "{$m->toUnit?->name} — {$m->toRoom?->name}",
                'is_cross_unit' => $m->is_cross_unit,
                'status' => $m->status->value,
                'status_label' => $m->status->label(),
                'requester_name' => $m->requester?->name,
                'created_at' => $m->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Mutations/Index', [
            'mutations' => $paginator,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'options' => [
                'statuses' => collect(MutationStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])->values(),
            ],
            'can' => [
                'create' => $user->can('request', [Mutation::class, null]),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('request', [Mutation::class, null]);

        $user = $request->user();

        $assets = Asset::query()
            ->visibleTo($user)
            ->with(['unit', 'room'])
            ->whereNull('cancelled_at')
            ->where('status', AssetStatus::SIAP_PAKAI->value)
            ->orderBy('name')
            ->get()
            ->map(fn (Asset $a) => [
                'id' => $a->id,
                'inventory_code' => $a->inventory_code,
                'name' => $a->name,
                'unit_id' => $a->unit_id,
                'unit_name' => $a->unit?->name,
                'room_id' => $a->room_id,
                'room_name' => $a->room?->name,
            ])
            ->values();

        $buildings = Building::query()
            ->where('is_active', true)
            ->with(['floors' => fn ($fq) => $fq->where('is_active', true)->orderBy('level')->with(['rooms' => fn ($rq) => $rq->where('is_active', true)->with('unit')->orderBy('name')])])
            ->orderBy('name')
            ->get()
            ->map(fn (Building $b) => [
                'id' => $b->id,
                'name' => $b->name,
                'floors' => $b->floors->map(fn ($f) => [
                    'id' => $f->id,
                    'name' => $f->name,
                    'rooms' => $f->rooms->map(fn (Room $r) => [
                        'id' => $r->id,
                        'name' => $r->name,
                        'unit_id' => $r->unit_id,
                        'unit_name' => $r->unit?->name,
                    ])->values(),
                ])->values(),
            ])
            ->values();

        $reasons = ReasonTemplate::query()
            ->where('context', ReasonContext::MUTASI)
            ->where('is_active', true)
            ->pluck('text')
            ->values();

        return Inertia::render('Mutations/Create', [
            'assets' => $assets,
            'buildings' => $buildings,
            'reasonTemplates' => $reasons,
            'preselectedAssetId' => $request->integer('asset_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'to_room_id' => ['required', 'integer', 'exists:rooms,id'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [], [
            'asset_id' => 'Aset',
            'to_room_id' => 'Ruangan tujuan',
            'reason' => 'Alasan mutasi',
        ]);

        $asset = Asset::query()->findOrFail((int) $validated['asset_id']);
        Gate::authorize('request', [Mutation::class, $asset]);

        $toRoom = Room::query()->findOrFail((int) $validated['to_room_id']);
        $mutation = $this->mutationService->request($asset, $toRoom, $request->user(), $validated['reason']);

        return redirect()
            ->route('mutations.show', $mutation->id)
            ->with('success', "Pengajuan mutasi {$mutation->number} berhasil dibuat.");
    }

    public function show(Request $request, Mutation $mutation): Response
    {
        Gate::authorize('view', $mutation);

        $mutation->load([
            'asset.unit',
            'asset.room',
            'fromUnit',
            'fromRoom',
            'toUnit',
            'toRoom',
            'requester',
            'processor',
            'receiver',
            'approvals.approver',
            'approvals.onBehalfOf',
        ]);

        $user = $request->user();

        return Inertia::render('Mutations/Show', [
            'mutation' => [
                'id' => $mutation->id,
                'number' => $mutation->number,
                'status' => $mutation->status->value,
                'status_label' => $mutation->status->label(),
                'reason' => $mutation->reason,
                'is_cross_unit' => $mutation->is_cross_unit,
                'requires_management' => $mutation->requires_management,
                'from_unit_name' => $mutation->fromUnit?->name,
                'from_room_name' => $mutation->fromRoom?->name,
                'to_unit_name' => $mutation->toUnit?->name,
                'to_room_name' => $mutation->toRoom?->name,
                'requester_name' => $mutation->requester?->name,
                'processor_name' => $mutation->processor?->name,
                'receiver_name' => $mutation->receiver?->name,
                'processed_at' => $mutation->processed_at?->toIso8601String(),
                'received_at' => $mutation->received_at?->toIso8601String(),
                'cancelled_reason' => $mutation->cancelled_reason,
                'created_at' => $mutation->created_at?->toIso8601String(),
                'asset' => $mutation->asset ? [
                    'id' => $mutation->asset->id,
                    'inventory_code' => $mutation->asset->inventory_code,
                    'name' => $mutation->asset->name,
                    'status' => $mutation->asset->status->value,
                    'acquisition_value' => (float) $mutation->asset->acquisition_value,
                ] : null,
                'approvals' => $mutation->approvals->map(fn ($a) => [
                    'id' => $a->id,
                    'step' => $a->step->value,
                    'step_label' => $a->step->label(),
                    'sequence' => $a->sequence,
                    'decision' => $a->decision->value,
                    'decision_label' => $a->decision->label(),
                    'approver_name' => $a->approver?->name,
                    'on_behalf_of_name' => $a->onBehalfOf?->name,
                    'reason' => $a->reason,
                    'decided_at' => $a->decided_at?->toIso8601String(),
                ])->values(),
            ],
            'can' => [
                'process' => $mutation->status === MutationStatus::DIAJUKAN && $mutation->processed_at === null && $user->can('process', $mutation),
                'receive' => $mutation->status === MutationStatus::DISETUJUI && $user->can('receive', $mutation),
                'cancel' => in_array($mutation->status, [MutationStatus::DIAJUKAN, MutationStatus::DISETUJUI], true) && $user->can('cancel', $mutation),
            ],
        ]);
    }

    public function process(Request $request, Mutation $mutation): RedirectResponse
    {
        Gate::authorize('process', $mutation);

        $this->mutationService->process($mutation, $request->user());

        return back()->with('success', 'Pengajuan mutasi telah diproses.');
    }

    public function receive(Request $request, Mutation $mutation): RedirectResponse
    {
        Gate::authorize('receive', $mutation);

        $this->mutationService->receive($mutation, $request->user());

        return back()->with('success', 'Mutasi diterima dan lokasi aset diperbarui.');
    }

    public function cancel(Request $request, Mutation $mutation): RedirectResponse
    {
        Gate::authorize('cancel', $mutation);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [], ['reason' => 'Alasan pembatalan']);

        $this->mutationService->cancel($mutation, $request->user(), $validated['reason']);

        return back()->with('success', 'Pengajuan mutasi dibatalkan.');
    }

    public function beritaAcara(Mutation $mutation): HttpResponse
    {
        Gate::authorize('view', $mutation);

        $mutation->load(['asset.brand', 'fromUnit', 'fromRoom', 'toUnit', 'toRoom', 'requester', 'receiver']);

        $pdf = Pdf::loadView('pdf.mutation-ba', [
            'mutation' => $mutation,
            'orgName' => (string) Settings::get('organization.name', 'RSUD'),
            'orgAddress' => (string) Settings::get('organization.address', ''),
            'dateText' => now('Asia/Jakarta')->translatedFormat('d F Y'),
        ]);

        return $pdf->download('BA-Mutasi-'.str_replace('/', '-', $mutation->number).'.pdf');
    }
}
