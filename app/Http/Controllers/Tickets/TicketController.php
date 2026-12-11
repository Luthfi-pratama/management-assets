<?php

namespace App\Http\Controllers\Tickets;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\TicketFunctionTestResult;
use App\Enums\TicketStatus;
use App\Enums\TicketUsability;
use App\Enums\Urgency;
use App\Exceptions\InvalidAssetTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tickets\AssignTicketRequest;
use App\Http\Requests\Tickets\CancelTicketRequest;
use App\Http\Requests\Tickets\CompleteTicketRequest;
use App\Http\Requests\Tickets\ReopenTicketRequest;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Http\Requests\Tickets\UpdateTicketWorkRequest;
use App\Models\Asset;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vendor;
use App\Services\TicketService;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketService $ticketService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Ticket::class);

        $user = $request->user();
        $isTechnician = $user->hasRole('TEKNISI_PEMELIHARAAN');
        $defaultTab = $isTechnician ? 'queue' : ($user->can('ticket.create') ? 'mine' : 'all');
        $tab = (string) $request->string('tab', $defaultTab);

        $search = trim((string) $request->string('search', ''));
        $status = (string) $request->string('status', '');
        $urgency = (string) $request->string('urgency', '');
        $slaFilter = (string) $request->string('sla', '');

        $query = Ticket::query()
            ->visibleTo($user)
            ->with(['asset.unit', 'asset.room', 'reporter', 'assignee']);

        if ($tab === 'mine') {
            $query->where('reporter_id', $user->id);
        } elseif ($tab === 'queue') {
            $query->where('status', TicketStatus::BARU->value);
            if ($user->technician_field !== null) {
                $query->where('technician_field', $user->technician_field->value);
            }
        } elseif ($tab === 'assigned') {
            $query->where('assigned_to', $user->id)
                ->whereNotIn('status', [TicketStatus::DITUTUP->value, TicketStatus::DIBATALKAN->value]);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhere('symptom', 'like', "%{$search}%")
                    ->orWhereHas('asset', function ($aq) use ($search): void {
                        $aq->where('name', 'like', "%{$search}%")
                            ->orWhere('inventory_code', 'like', "%{$search}%");
                    });
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($urgency !== '') {
            $query->where('urgency', $urgency);
        }

        if ($slaFilter === 'breached') {
            $query->where('is_sla_breached', true);
        }

        $paginator = $query
            ->orderByDesc('is_sla_breached')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Ticket $ticket) => $this->transformSummary($ticket));

        return Inertia::render('Tickets/Index', [
            'tickets' => $paginator,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'status' => $status,
                'urgency' => $urgency,
                'sla' => $slaFilter,
            ],
            'options' => [
                'statuses' => collect(TicketStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])->values(),
                'urgencies' => collect(Urgency::cases())->map(fn ($u) => ['value' => $u->value, 'label' => $u->label()])->values(),
            ],
            'can' => [
                'create' => $user->can('ticket.create'),
                'process' => $user->can('ticket.process'),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $user = $request->user();
        $assetId = $request->integer('asset_id');
        $selectedAsset = null;
        $activeTicket = null;

        if ($assetId > 0) {
            $selectedAsset = Asset::query()
                ->with(['unit', 'room', 'subcategory'])
                ->findOrFail($assetId);

            Gate::authorize('create', [Ticket::class, $selectedAsset]);

            $activeTicket = Ticket::query()
                ->where('asset_id', $selectedAsset->id)
                ->whereNotIn('status', [TicketStatus::DITUTUP->value, TicketStatus::DIBATALKAN->value])
                ->latest('id')
                ->first();
        } else {
            Gate::authorize('create', [Ticket::class, null]);
        }

        $assets = Asset::query()
            ->visibleTo($user)
            ->with(['unit', 'room', 'subcategory'])
            ->whereNull('cancelled_at')
            ->whereNotIn('status', [
                AssetStatus::TERDAFTAR_DRAFT->value,
                AssetStatus::DIUSULKAN_HAPUS->value,
                AssetStatus::DIHAPUSKAN->value,
            ])
            ->orderBy('name')
            ->limit(200)
            ->get()
            ->map(fn (Asset $a) => [
                'id' => $a->id,
                'inventory_code' => $a->inventory_code,
                'name' => $a->name,
                'unit_name' => $a->unit?->name,
                'room_name' => $a->room?->name,
                'status' => $a->status->value,
                'technician_field' => $a->subcategory?->technician_field?->value,
                'technician_field_label' => $a->subcategory?->technician_field?->label(),
            ])
            ->values();

        return Inertia::render('Tickets/Create', [
            'assets' => $assets,
            'selectedAsset' => $selectedAsset ? [
                'id' => $selectedAsset->id,
                'inventory_code' => $selectedAsset->inventory_code,
                'name' => $selectedAsset->name,
                'unit_name' => $selectedAsset->unit?->name,
                'room_name' => $selectedAsset->room?->name,
                'status' => $selectedAsset->status->value,
                'technician_field' => $selectedAsset->subcategory?->technician_field?->value,
                'technician_field_label' => $selectedAsset->subcategory?->technician_field?->label(),
            ] : null,
            'activeTicket' => $activeTicket ? [
                'id' => $activeTicket->id,
                'number' => $activeTicket->number,
                'status' => $activeTicket->status->value,
                'status_label' => $activeTicket->status->label(),
            ] : null,
            'options' => [
                'urgencies' => collect(Urgency::cases())->map(fn ($u) => ['value' => $u->value, 'label' => $u->label()])->values(),
                'usabilities' => collect(TicketUsability::cases())->map(fn ($u) => ['value' => $u->value, 'label' => $u->label()])->values(),
            ],
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $asset = Asset::query()->with('subcategory', 'unit')->findOrFail($request->integer('asset_id'));
        Gate::authorize('create', [Ticket::class, $asset]);

        try {
            $ticket = $this->ticketService->create(
                $asset,
                $request->user(),
                $request->validated(),
                $request->file('photo'),
            );
        } catch (InvalidAssetTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('tickets.show', $ticket->id)
            ->with('success', "Tiket {$ticket->number} berhasil dibuat.");
    }

    public function show(Request $request, Ticket $ticket): Response
    {
        Gate::authorize('view', $ticket);

        $ticket->load([
            'asset.unit',
            'asset.room.floor.building',
            'asset.subcategory',
            'asset.vendor',
            'asset.serviceContracts.vendor',
            'reporter',
            'assignee',
            'vendor',
            'histories.changer',
            'attachments.uploader',
        ]);

        $user = $request->user();
        $asset = $ticket->asset;
        $status = $ticket->status;

        $technicians = [];
        if ($user->can('assign', $ticket)) {
            $technicians = User::role('TEKNISI_PEMELIHARAAN')
                ->where('is_active', true)
                ->where('technician_field', $ticket->technician_field->value)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name])
                ->values();
        }

        $vendors = [];
        if ($user->can('process', $ticket)) {
            $vendors = Vendor::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'phone'])
                ->map(fn (Vendor $v) => ['id' => $v->id, 'name' => $v->name, 'phone' => $v->phone])
                ->values();
        }

        $isAssignedOrCoord = ((int) $ticket->assigned_to === (int) $user->id)
            || ($user->is_ticket_coordinator && $user->technician_field === $ticket->technician_field);

        $reopenDays = max(1, (int) Settings::get('ticket.reopen_days', 7));
        $canReopenWindow = $ticket->closed_at !== null && ! $ticket->closed_at->copy()->addDays($reopenDays)->isPast();

        $today = today('Asia/Jakarta');
        $activeContract = $asset?->serviceContracts
            ?->first(fn ($c) => $c->is_active && $c->starts_on <= $today && $c->ends_on >= $today);

        $warrantyActive = ($asset?->warranty_ends_on !== null && $asset->warranty_ends_on->gte($today))
            || $activeContract !== null;

        return Inertia::render('Tickets/Show', [
            'ticket' => [
                'id' => $ticket->id,
                'number' => $ticket->number,
                'urgency' => $ticket->urgency->value,
                'urgency_label' => $ticket->urgency->label(),
                'symptom' => $ticket->symptom,
                'usability' => $ticket->usability->value,
                'usability_label' => $ticket->usability->label(),
                'status' => $status->value,
                'status_label' => $status->label(),
                'technician_field' => $ticket->technician_field->value,
                'technician_field_label' => $ticket->technician_field->label(),
                'assigned_to' => $ticket->assigned_to,
                'assignee_name' => $ticket->assignee?->name,
                'reporter_name' => $ticket->reporter?->name,
                'response_due_at' => $ticket->response_due_at?->toIso8601String(),
                'resolution_due_at' => $ticket->resolution_due_at?->toIso8601String(),
                'responded_at' => $ticket->responded_at?->toIso8601String(),
                'started_at' => $ticket->started_at?->toIso8601String(),
                'completed_at' => $ticket->completed_at?->toIso8601String(),
                'closed_at' => $ticket->closed_at?->toIso8601String(),
                'cancelled_reason' => $ticket->cancelled_reason,
                'diagnosis' => $ticket->diagnosis,
                'action_taken' => $ticket->action_taken,
                'spare_parts' => $ticket->spare_parts,
                'cost' => (float) $ticket->cost,
                'vendor_id' => $ticket->vendor_id,
                'vendor_name' => $ticket->vendor?->name,
                'sent_to_vendor_at' => $ticket->sent_to_vendor_at?->toIso8601String(),
                'returned_from_vendor_at' => $ticket->returned_from_vendor_at?->toIso8601String(),
                'function_test_result' => $ticket->function_test_result?->value,
                'function_test_result_label' => $ticket->function_test_result?->label(),
                'reopened_count' => $ticket->reopened_count,
                'is_sla_breached' => $this->isSlaCurrentlyBreached($ticket),
                'created_at' => $ticket->created_at?->toIso8601String(),
                'asset' => $asset ? [
                    'id' => $asset->id,
                    'inventory_code' => $asset->inventory_code,
                    'name' => $asset->name,
                    'status' => $asset->status->value,
                    'condition' => $asset->condition->value,
                    'unit_name' => $asset->unit?->name,
                    'room_name' => $asset->room?->name,
                    'subcategory_name' => $asset->subcategory?->name,
                    'warranty_active' => $warrantyActive,
                    'warranty_ends_on' => $asset->warranty_ends_on?->format('Y-m-d') ?? $activeContract?->ends_on?->format('Y-m-d'),
                    'vendor_name' => $activeContract?->vendor?->name ?? $asset->vendor?->name,
                    'vendor_phone' => $activeContract?->vendor?->phone ?? $asset->vendor?->phone,
                    'vendor_contact' => $activeContract?->vendor?->contact_person ?? $asset->vendor?->contact_person,
                    'contract_number' => $activeContract?->number,
                ] : null,
                'histories' => $ticket->histories->map(fn ($h) => [
                    'id' => $h->id,
                    'from_status' => $h->from_status?->value,
                    'to_status' => $h->to_status->value,
                    'to_status_label' => $h->to_status->label(),
                    'note' => $h->note,
                    'changed_by_name' => $h->changer?->name ?? 'Sistem',
                    'created_at' => $h->created_at?->toIso8601String(),
                ])->values(),
                'attachments' => $ticket->attachments->map(fn (Attachment $a) => [
                    'id' => $a->id,
                    'category' => $a->category->value,
                    'original_name' => $a->original_name,
                    'size' => $a->size,
                    'uploader_name' => $a->uploader?->name,
                    'created_at' => $a->created_at?->toIso8601String(),
                    'download_url' => route('tickets.attachments.download', [$ticket->id, $a->id]),
                ])->values(),
            ],
            'technicians' => $technicians,
            'vendors' => $vendors,
            'options' => [
                'function_test_results' => collect(TicketFunctionTestResult::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()])->values(),
                'conditions' => collect(AssetCondition::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values(),
            ],
            'can' => [
                'claim' => $status === TicketStatus::BARU && $user->can('process', $ticket),
                'assign' => in_array($status, [TicketStatus::BARU, TicketStatus::DITUGASKAN], true) && $user->can('assign', $ticket),
                'start' => $status === TicketStatus::DITUGASKAN && $user->can('process', $ticket) && $isAssignedOrCoord,
                'update_work' => in_array($status, [TicketStatus::DIKERJAKAN, TicketStatus::MENUNGGU_SUKU_CADANG, TicketStatus::DI_VENDOR], true) && $user->can('process', $ticket) && $isAssignedOrCoord,
                'complete' => in_array($status, [TicketStatus::DIKERJAKAN, TicketStatus::MENUNGGU_SUKU_CADANG, TicketStatus::DI_VENDOR], true) && $user->can('process', $ticket) && $isAssignedOrCoord,
                'confirm' => $status === TicketStatus::SELESAI && $user->can('confirm', $ticket),
                'reopen' => $status === TicketStatus::DITUTUP && $canReopenWindow && Gate::allows('reopen', $ticket),
                'cancel' => in_array($status, [TicketStatus::BARU, TicketStatus::DITUGASKAN], true) && Gate::allows('cancel', $ticket),
                'propose_disposal' => $ticket->function_test_result === TicketFunctionTestResult::TIDAK_LAIK
                    && $user->can('disposal.propose')
                    && $asset !== null
                    && in_array($asset->status, [AssetStatus::SIAP_PAKAI, AssetStatus::TIDAK_LAIK_PAKAI], true),
            ],
        ]);
    }

    public function claim(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('process', $ticket);

        $this->ticketService->claim($ticket, $request->user());

        return back()->with('success', 'Tiket berhasil diambil.');
    }

    public function assign(AssignTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('assign', $ticket);

        $assignee = User::query()->findOrFail($request->integer('assigned_to'));
        $this->ticketService->assign($ticket, $request->user(), $assignee);

        return back()->with('success', "Tiket berhasil ditugaskan ke {$assignee->name}.");
    }

    public function start(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('process', $ticket);

        try {
            $this->ticketService->startWork($ticket, $request->user());
        } catch (InvalidAssetTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengerjaan tiket dimulai.');
    }

    public function updateWork(UpdateTicketWorkRequest $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('process', $ticket);

        $this->ticketService->updateWork($ticket, $request->user(), $request->validated());

        return back()->with('success', 'Catatan perbaikan berhasil diperbarui.');
    }

    public function complete(CompleteTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('process', $ticket);

        try {
            $this->ticketService->complete(
                $ticket,
                $request->user(),
                $request->validated(),
                $request->file('attachment'),
            );
        } catch (InvalidAssetTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Perbaikan tiket selesai dan menunggu konfirmasi unit.');
    }

    public function confirm(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('confirm', $ticket);

        $this->ticketService->confirm($ticket, $request->user(), $request->string('note')->toString());

        return back()->with('success', 'Tiket dikonfirmasi dan ditutup.');
    }

    public function reopen(ReopenTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('reopen', $ticket);

        try {
            $this->ticketService->reopen($ticket, $request->user(), $request->validated('reason'));
        } catch (InvalidAssetTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Tiket dibuka kembali untuk pengerjaan ulang.');
    }

    public function cancel(CancelTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('cancel', $ticket);

        try {
            $this->ticketService->cancel($ticket, $request->user(), $request->validated('reason'));
        } catch (InvalidAssetTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Tiket berhasil dibatalkan.');
    }

    public function downloadAttachment(Ticket $ticket, Attachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $ticket);

        if ($attachment->attachable_type !== $ticket->getMorphClass() || (int) $attachment->attachable_id !== (int) $ticket->id) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($attachment->path)) {
            abort(404);
        }

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    /**
     * @return array<string, mixed>
     */
    private function transformSummary(Ticket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'number' => $ticket->number,
            'asset_id' => $ticket->asset_id,
            'asset_code' => $ticket->asset?->inventory_code,
            'asset_name' => $ticket->asset?->name,
            'unit_name' => $ticket->asset?->unit?->name,
            'urgency' => $ticket->urgency->value,
            'urgency_label' => $ticket->urgency->label(),
            'status' => $ticket->status->value,
            'status_label' => $ticket->status->label(),
            'technician_field' => $ticket->technician_field->value,
            'technician_field_label' => $ticket->technician_field->label(),
            'assignee_name' => $ticket->assignee?->name,
            'reporter_name' => $ticket->reporter?->name,
            'response_due_at' => $ticket->response_due_at?->toIso8601String(),
            'resolution_due_at' => $ticket->resolution_due_at?->toIso8601String(),
            'responded_at' => $ticket->responded_at?->toIso8601String(),
            'is_sla_breached' => $this->isSlaCurrentlyBreached($ticket),
            'created_at' => $ticket->created_at?->toIso8601String(),
        ];
    }

    private function isSlaCurrentlyBreached(Ticket $ticket): bool
    {
        if ($ticket->is_sla_breached) {
            return true;
        }

        if (in_array($ticket->status, [TicketStatus::SELESAI, TicketStatus::DITUTUP, TicketStatus::DIBATALKAN], true)) {
            return false;
        }

        $now = now();

        if ($ticket->responded_at === null && $ticket->response_due_at !== null && $ticket->response_due_at->lt($now)) {
            return true;
        }

        return $ticket->resolution_due_at !== null && $ticket->resolution_due_at->lt($now);
    }
}
