<?php

namespace App\Http\Controllers\Assets;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Enums\MaintenanceType;
use App\Enums\ReasonContext;
use App\Enums\StockOpnameStatus;
use App\Exceptions\InvalidAssetTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\CancelAssetRequest;
use App\Http\Requests\Assets\StoreAssetRequest;
use App\Http\Requests\Assets\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use App\Models\DisposalItem;
use App\Models\Loan;
use App\Models\MaintenanceRecord;
use App\Models\ReasonTemplate;
use App\Models\StockOpnameItem;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use App\Services\AssetService;
use App\Services\AssetStatusService;
use App\Services\DepreciationCalculator;
use App\Services\MaintenanceScheduler;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssetController extends Controller
{
    public function __construct(
        private readonly AssetService $assetService,
        private readonly AssetStatusService $statusService,
        private readonly MaintenanceScheduler $maintenanceScheduler,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Asset::class);

        $user = $request->user();
        $canViewValue = $this->canViewFinancialValue($user);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', 'all'),
            'condition' => (string) $request->query('condition', 'all'),
            'unit_id' => (string) $request->query('unit_id', 'all'),
            'category_id' => (string) $request->query('category_id', 'all'),
            'subcategory_id' => (string) $request->query('subcategory_id', 'all'),
            'compliance' => (string) $request->query('compliance', 'all'),
            'cancelled' => (string) $request->query('cancelled', 'exclude'),
        ];

        $query = Asset::query()
            ->visibleTo($user)
            ->with(['subcategory.category', 'room.unit', 'brand', 'maintenanceSchedules']);

        if ($filters['cancelled'] === 'only') {
            $query->whereNotNull('cancelled_at');
        } elseif ($filters['cancelled'] !== 'all') {
            $query->whereNull('cancelled_at');
        }

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($q) use ($search): void {
                $q->where('inventory_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%");
            });
        }

        if ($filters['status'] !== 'all' && AssetStatus::tryFrom($filters['status']) !== null) {
            $query->where('status', $filters['status']);
        }

        if ($filters['condition'] !== 'all' && AssetCondition::tryFrom($filters['condition']) !== null) {
            $query->where('condition', $filters['condition']);
        }

        if ($filters['unit_id'] !== 'all' && ctype_digit($filters['unit_id'])) {
            $query->where('unit_id', (int) $filters['unit_id']);
        }

        if ($filters['category_id'] !== 'all' && ctype_digit($filters['category_id'])) {
            $categoryId = (int) $filters['category_id'];
            $query->whereHas('subcategory', fn ($q) => $q->where('category_id', $categoryId));
        }

        if ($filters['subcategory_id'] !== 'all' && ctype_digit($filters['subcategory_id'])) {
            $query->where('subcategory_id', (int) $filters['subcategory_id']);
        }

        if ($filters['compliance'] !== 'all') {
            $today = now('Asia/Jakarta')->toDateString();
            $due30 = now('Asia/Jakarta')->addDays(30)->toDateString();

            match ($filters['compliance']) {
                'KALIBRASI_KEDALUWARSA' => $query->whereHas('maintenanceSchedules', fn ($q) => $q->where('is_active', true)->where('type', MaintenanceType::KALIBRASI->value)->whereDate('next_due_on', '<', $today)),
                'PERLU_KALIBRASI' => $query->whereHas('maintenanceSchedules', fn ($q) => $q->where('is_active', true)->where('type', MaintenanceType::KALIBRASI->value)->whereDate('next_due_on', '>=', $today)->whereDate('next_due_on', '<=', $due30)),
                'PERLU_SERVIS' => $query->whereHas('maintenanceSchedules', fn ($q) => $q->where('is_active', true)->where('type', MaintenanceType::PM->value)->whereDate('next_due_on', '<=', $due30)),
                'GARANSI_HAMPIR_HABIS' => $query->whereNotNull('warranty_ends_on')->whereDate('warranty_ends_on', '>=', $today)->whereDate('warranty_ends_on', '<=', now('Asia/Jakarta')->addDays((int) Settings::get('warranty.warning_days'))->toDateString()),
                default => null,
            };
        }

        $assets = $query
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Asset $asset): array => [
                'id' => $asset->id,
                'inventory_code' => $asset->inventory_code,
                'name' => $asset->name,
                'model' => $asset->model,
                'serial_number' => $asset->serial_number,
                'brand_name' => $asset->brand?->name,
                'category_name' => $asset->subcategory?->category?->name,
                'subcategory_name' => $asset->subcategory?->name,
                'unit_name' => $asset->room?->unit?->name,
                'room_name' => $asset->room?->name,
                'status' => $asset->status->value,
                'condition' => $asset->condition->value,
                'compliance_flags' => $asset->complianceFlags(),
                'is_extracomptable' => $asset->is_extracomptable,
                'requires_function_test' => $asset->requiresFunctionTest(),
                'is_cancelled' => $asset->isCancelled(),
                'acquisition_value' => $canViewValue ? (float) $asset->acquisition_value : null,
            ]);

        $unitQuery = Unit::query()->where('is_active', true)->orderBy('name');
        if (! $user->can('asset.view_all')) {
            $unitQuery->whereIn('id', $user->units()->pluck('units.id'));
        }

        return Inertia::render('Assets/Index', [
            'assets' => $assets,
            'filters' => $filters,
            'canViewValue' => $canViewValue,
            'options' => [
                'statuses' => collect(AssetStatus::cases())->map(fn (AssetStatus $s): array => [
                    'value' => $s->value,
                    'label' => $s->label(),
                ])->all(),
                'conditions' => collect(AssetCondition::cases())->map(fn (AssetCondition $c): array => [
                    'value' => $c->value,
                    'label' => $c->label(),
                ])->all(),
                'units' => $unitQuery->get(['id', 'name'])->map(fn (Unit $u): array => [
                    'value' => (string) $u->id,
                    'label' => $u->name,
                ])->all(),
                'categories' => AssetCategory::query()->orderBy('name')->get(['id', 'name'])->map(fn (AssetCategory $c): array => [
                    'value' => (string) $c->id,
                    'label' => $c->name,
                ])->all(),
                'subcategories' => AssetSubcategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'category_id', 'name'])->map(fn (AssetSubcategory $s): array => [
                    'value' => (string) $s->id,
                    'category_id' => (string) $s->category_id,
                    'label' => $s->name,
                ])->all(),
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Asset::class);

        return Inertia::render('Assets/Create', [
            'formOptions' => $this->formOptions(),
        ]);
    }

    public function store(StoreAssetRequest $request): RedirectResponse
    {
        $asset = $this->assetService->create(
            $request->validated(),
            $request->user(),
            $request->file('photo'),
        );

        return redirect()
            ->route('assets.show', $asset)
            ->with('success', "Aset {$asset->inventory_code} berhasil dicatat sebagai draf.");
    }

    public function show(Request $request, Asset $asset): Response
    {
        Gate::authorize('view', $asset);

        $user = $request->user();
        $canViewValue = $this->canViewFinancialValue($user);

        $asset->load([
            'subcategory.category',
            'bmdCode',
            'brand',
            'room.floor.building',
            'unit',
            'fundingSource',
            'vendor',
            'parentAsset',
            'childAssets.room',
            'creator',
            'statusHistories.changer',
            'locationHistories.room',
            'locationHistories.unit',
            'attachments.uploader',
            'labelPrints.printer',
            'receiptItems.receipt:id,number,bast_number,status,received_on',
            'tickets.reporter',
            'tickets.assignee',
            'maintenanceSchedules',
            'maintenanceRecords.performer',
            'maintenanceRecords.attachments',
            'loans.ownerUnit',
            'loans.borrowerUnit',
            'serviceContracts.vendor',
        ]);

        $qrUrl = rtrim((string) config('app.url'), '/').'/a/'.rawurlencode($asset->inventory_code);
        $qrSvg = (string) QrCode::format('svg')->size(140)->margin(0)->generate($qrUrl);

        $disposalSk = null;
        if ($asset->status === AssetStatus::DIHAPUSKAN) {
            $disposalItem = DisposalItem::query()
                ->with('disposal')
                ->where('asset_id', $asset->id)
                ->whereHas('disposal', fn ($q) => $q->whereNotNull('finalized_at'))
                ->latest('id')
                ->first();

            if ($disposalItem?->disposal) {
                $disposalSk = [
                    'disposal_id' => $disposalItem->disposal->id,
                    'number' => $disposalItem->disposal->number,
                    'sk_number' => $disposalItem->disposal->sk_number,
                    'sk_date' => $disposalItem->disposal->sk_date?->format('Y-m-d'),
                    'follow_up_type_label' => $disposalItem->disposal->follow_up_type?->label(),
                ];
            }
        }

        $activeOpname = null;
        if ($user->can('opname.check')) {
            $opnameItem = StockOpnameItem::query()
                ->with('stockOpname')
                ->where('asset_id', $asset->id)
                ->whereHas('stockOpname', fn ($q) => $q->where('status', StockOpnameStatus::BERJALAN->value))
                ->latest('id')
                ->first();

            if ($opnameItem?->stockOpname && $user->can('check', $opnameItem->stockOpname)) {
                $activeOpname = [
                    'opname_id' => $opnameItem->stockOpname->id,
                    'opname_number' => $opnameItem->stockOpname->number,
                    'room_id' => $asset->room_id,
                    'condition' => $asset->condition->value,
                    'result' => $opnameItem->result->value,
                ];
            }
        }

        $depreciation = $canViewValue
            ? app(DepreciationCalculator::class)->bookValueAt($asset, now('Asia/Jakarta'))
            : null;

        return Inertia::render('Assets/Show', [
            'asset' => [
                'id' => $asset->id,
                'inventory_code' => $asset->inventory_code,
                'name' => $asset->name,
                'model' => $asset->model,
                'serial_number' => $asset->serial_number,
                'category_name' => $asset->subcategory?->category?->name,
                'category_code' => $asset->subcategory?->category?->code,
                'subcategory_name' => $asset->subcategory?->name,
                'bmd_code' => $asset->bmdCode ? "{$asset->bmdCode->code} — {$asset->bmdCode->name}" : null,
                'brand_name' => $asset->brand?->name,
                'building_name' => $asset->room?->floor?->building?->name,
                'floor_name' => $asset->room?->floor?->name,
                'room_name' => $asset->room?->name,
                'unit_name' => $asset->unit?->name,
                'acquisition_date' => $asset->acquisition_date?->format('Y-m-d'),
                'acquisition_value' => $canViewValue ? (float) $asset->acquisition_value : null,
                'residual_value' => $canViewValue ? (float) $asset->residual_value : null,
                'book_value' => $canViewValue ? $depreciation['book_value'] : null,
                'accumulated_depreciation' => $canViewValue ? $depreciation['accumulated'] : null,
                'useful_life_months' => $asset->useful_life_months,
                'funding_source_name' => $asset->fundingSource?->name,
                'contract_number' => $asset->contract_number,
                'vendor_name' => $asset->vendor?->name,
                'vendor_phone' => $asset->vendor?->phone,
                'warranty_starts_on' => $asset->warranty_starts_on?->format('Y-m-d'),
                'warranty_ends_on' => $asset->warranty_ends_on?->format('Y-m-d'),
                'permit_number' => $asset->permit_number,
                'risk_class' => $asset->risk_class,
                'requires_calibration' => $asset->requires_calibration,
                'manufacture_year' => $asset->manufacture_year,
                'parent_asset' => $asset->parentAsset ? [
                    'id' => $asset->parentAsset->id,
                    'inventory_code' => $asset->parentAsset->inventory_code,
                    'name' => $asset->parentAsset->name,
                ] : null,
                'child_assets' => $asset->childAssets->map(fn (Asset $child): array => [
                    'id' => $child->id,
                    'inventory_code' => $child->inventory_code,
                    'name' => $child->name,
                    'status' => $child->status->value,
                    'room_name' => $child->room?->name,
                ])->all(),
                'status' => $asset->status->value,
                'condition' => $asset->condition->value,
                'compliance_flags' => $asset->complianceFlags(),
                'is_extracomptable' => $asset->is_extracomptable,
                'requires_function_test' => $asset->requiresFunctionTest(),
                'is_cancelled' => $asset->isCancelled(),
                'cancelled_at' => $asset->cancelled_at?->toIso8601String(),
                'cancelled_reason' => $asset->cancelled_reason,
                'photo_url' => $asset->photo_path ? route('assets.photo', $asset) : null,
                'created_by_name' => $asset->creator?->name,
                'created_at' => $asset->created_at?->toIso8601String(),
                'qr_url' => $qrUrl,
                'qr_svg' => $qrSvg,
                'label_prints_count' => $asset->labelPrints->count(),
                'status_histories' => $asset->statusHistories->map(fn ($history): array => [
                    'id' => $history->id,
                    'from_status' => $history->from_status?->value,
                    'to_status' => $history->to_status->value,
                    'from_label' => $history->from_status?->label(),
                    'to_label' => $history->to_status->label(),
                    'to_condition' => $history->to_condition?->label(),
                    'reason' => $history->reason,
                    'changed_by' => $history->changer?->name ?? 'Sistem',
                    'created_at' => $history->created_at?->toIso8601String(),
                ])->all(),
                'location_histories' => $asset->locationHistories->map(fn ($history): array => [
                    'id' => $history->id,
                    'room_name' => $history->room?->name,
                    'unit_name' => $history->unit?->name,
                    'started_at' => $history->started_at?->toIso8601String(),
                    'ended_at' => $history->ended_at?->toIso8601String(),
                ])->all(),
                'attachments' => $asset->attachments->map(fn ($attachment): array => [
                    'id' => $attachment->id,
                    'category' => $attachment->category->value,
                    'category_label' => $attachment->category->label(),
                    'original_name' => $attachment->original_name,
                    'mime' => $attachment->mime,
                    'size' => $attachment->size,
                    'uploaded_by' => $attachment->uploader?->name,
                    'created_at' => $attachment->created_at?->toIso8601String(),
                    'download_url' => route('attachments.download', $attachment),
                ])->all(),
                'receipts' => $asset->receiptItems
                    ->filter(fn ($item): bool => $item->receipt !== null)
                    ->map(fn ($item): array => [
                        'id' => $item->receipt->id,
                        'number' => $item->receipt->number,
                        'bast_number' => $item->receipt->bast_number,
                        'received_on' => $item->receipt->received_on?->format('Y-m-d'),
                        'status' => $item->receipt->status->value,
                        'function_test_result' => $item->function_test_result?->value,
                        'confirmed_at' => $item->confirmed_at?->toIso8601String(),
                    ])
                    ->values()
                    ->all(),
                'tickets' => $asset->tickets->map(fn (Ticket $ticket): array => [
                    'id' => $ticket->id,
                    'number' => $ticket->number,
                    'urgency' => $ticket->urgency->value,
                    'status' => $ticket->status->value,
                    'symptom' => $ticket->symptom,
                    'reporter_name' => $ticket->reporter?->name,
                    'assignee_name' => $ticket->assignee?->name,
                    'cost' => (float) $ticket->cost,
                    'is_sla_breached' => $ticket->is_sla_breached,
                    'created_at' => $ticket->created_at?->toIso8601String(),
                ])->values()->all(),
                'maintenance_schedules' => $asset->maintenanceSchedules->map(fn ($s): array => [
                    'id' => $s->id,
                    'type' => $s->type->value,
                    'type_label' => $s->type->label(),
                    'interval_months' => $s->interval_months,
                    'next_due_on' => $s->next_due_on?->format('Y-m-d'),
                    'planned_executor_label' => $s->planned_executor->label(),
                    'is_active' => $s->is_active,
                ])->values()->all(),
                'maintenance_records' => $asset->maintenanceRecords->map(function (MaintenanceRecord $r): array {
                    $cert = $r->attachments->first();

                    return [
                        'id' => $r->id,
                        'type' => $r->type->value,
                        'type_label' => $r->type->label(),
                        'performed_on' => $r->performed_on?->format('Y-m-d'),
                        'executor_name' => $r->executor_name,
                        'result' => $r->result->value,
                        'result_label' => $r->result->label(),
                        'certificate_number' => $r->certificate_number,
                        'certificate_valid_until' => $r->certificate_valid_until?->format('Y-m-d'),
                        'next_due_on' => $r->next_due_on?->format('Y-m-d'),
                        'certificate_download_url' => $cert ? route('maintenance.certificates.download', [$r->id, $cert->id]) : null,
                    ];
                })->values()->all(),
                'loans' => $asset->loans->map(fn (Loan $l): array => [
                    'id' => $l->id,
                    'number' => $l->number,
                    'owner_unit_name' => $l->ownerUnit?->name,
                    'borrower_unit_name' => $l->borrowerUnit?->name,
                    'starts_on' => $l->starts_on?->format('Y-m-d'),
                    'due_on' => $l->due_on?->format('Y-m-d'),
                    'status' => $l->status->value,
                ])->values()->all(),
                'disposal_sk' => $disposalSk,
                'active_opname' => $activeOpname,
                'service_contracts' => $asset->serviceContracts->map(fn ($c): array => [
                    'id' => $c->id,
                    'number' => $c->number,
                    'vendor_name' => $c->vendor?->name,
                    'starts_on' => $c->starts_on?->format('Y-m-d'),
                    'ends_on' => $c->ends_on?->format('Y-m-d'),
                    'is_active' => $c->is_active,
                ])->values()->all(),
            ],
            'canViewValue' => $canViewValue,
            'can' => [
                'update' => $user->can('update', $asset),
                'validate' => $user->can('validate', $asset),
                'cancel' => $user->can('cancel', $asset),
                'print_label' => $user->can('printLabel', Asset::class),
                'upload_attachment' => $user->can('uploadAttachment', $asset),
                'update_technical' => $user->can('updateTechnical', $asset),
                'report_ticket' => $user->can('create', [Ticket::class, $asset])
                    && ! $asset->isCancelled()
                    && ! in_array($asset->status->value, ['TERDAFTAR_DRAFT', 'DIUSULKAN_HAPUS', 'DIHAPUSKAN'], true),
            ],
            'attachmentCategories' => collect(AttachmentCategory::cases())->map(fn (AttachmentCategory $c): array => [
                'value' => $c->value,
                'label' => $c->label(),
            ])->all(),
            'cancelReasons' => ReasonTemplate::query()
                ->where('context', ReasonContext::PEMBATALAN)
                ->where('is_active', true)
                ->pluck('text')
                ->all(),
            'technicalTransitions' => $this->allowedTechnicalTransitions($asset, $user),
        ]);
    }

    public function edit(Asset $asset): Response
    {
        Gate::authorize('update', $asset);

        return Inertia::render('Assets/Edit', [
            'asset' => [
                'id' => $asset->id,
                'inventory_code' => $asset->inventory_code,
                'name' => $asset->name,
                'subcategory_id' => (string) $asset->subcategory_id,
                'bmd_code_id' => (string) $asset->bmd_code_id,
                'brand_id' => (string) $asset->brand_id,
                'model' => $asset->model,
                'serial_number' => $asset->serial_number ?? '',
                'room_id' => (string) $asset->room_id,
                'unit_id' => (string) $asset->unit_id,
                'acquisition_date' => $asset->acquisition_date?->format('Y-m-d') ?? '',
                'acquisition_value' => (float) $asset->acquisition_value,
                'residual_value' => (float) $asset->residual_value,
                'useful_life_months' => $asset->useful_life_months,
                'funding_source_id' => (string) $asset->funding_source_id,
                'contract_number' => $asset->contract_number ?? '',
                'vendor_id' => $asset->vendor_id ? (string) $asset->vendor_id : '',
                'warranty_starts_on' => $asset->warranty_starts_on?->format('Y-m-d') ?? '',
                'warranty_ends_on' => $asset->warranty_ends_on?->format('Y-m-d') ?? '',
                'permit_number' => $asset->permit_number ?? '',
                'risk_class' => $asset->risk_class ?? '',
                'requires_calibration' => $asset->requires_calibration,
                'manufacture_year' => $asset->manufacture_year ? (string) $asset->manufacture_year : '',
                'parent_asset_id' => $asset->parent_asset_id ? (string) $asset->parent_asset_id : '',
                'photo_url' => $asset->photo_path ? route('assets.photo', $asset) : null,
            ],
            'formOptions' => $this->formOptions($asset->id),
        ]);
    }

    public function update(UpdateAssetRequest $request, Asset $asset): RedirectResponse
    {
        $updated = $this->assetService->update(
            $asset,
            $request->validated(),
            $request->user(),
            $request->file('photo'),
        );

        return redirect()
            ->route('assets.show', $updated)
            ->with('success', "Data aset {$updated->inventory_code} berhasil diperbarui.");
    }

    public function validateAsset(Request $request, Asset $asset): RedirectResponse
    {
        Gate::authorize('validate', $asset);

        try {
            $this->statusService->transition(
                $asset,
                AssetStatus::SIAP_PAKAI,
                $request->user(),
                'Validasi data aset oleh Admin Aset',
                $asset,
            );

            $this->maintenanceScheduler->createInitialSchedules($asset->fresh(), now('Asia/Jakarta'));
        } catch (InvalidAssetTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Aset {$asset->inventory_code} divalidasi dan berstatus Siap Pakai.");
    }

    public function cancel(CancelAssetRequest $request, Asset $asset): RedirectResponse
    {
        $this->assetService->cancelDraft(
            $asset,
            $request->user(),
            $request->validated('reason'),
        );

        return back()->with('success', "Draf aset {$asset->inventory_code} telah dibatalkan.");
    }

    public function updateTechnical(Request $request, Asset $asset): RedirectResponse
    {
        Gate::authorize('updateTechnical', $asset);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(AssetStatus::class)],
            'condition' => ['required', Rule::enum(AssetCondition::class)],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ], [], [
            'status' => 'Status operasional',
            'condition' => 'Kondisi fisik',
            'reason' => 'Alasan perubahan',
        ]);

        try {
            $this->statusService->transition(
                $asset,
                AssetStatus::from($validated['status']),
                $request->user(),
                $validated['reason'],
                $asset,
                AssetCondition::from($validated['condition']),
            );
        } catch (InvalidAssetTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Status teknis aset {$asset->inventory_code} berhasil diperbarui.");
    }

    public function photo(Asset $asset): BinaryFileResponse
    {
        Gate::authorize('view', $asset);

        if (! $asset->photo_path || ! Storage::disk('local')->exists($asset->photo_path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($asset->photo_path));
    }

    public function search(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Asset::class);

        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json(['results' => []]);
        }

        $results = Asset::query()
            ->visibleTo($request->user())
            ->whereNull('cancelled_at')
            ->with(['unit:id,name', 'room:id,name', 'subcategory:id,name'])
            ->where(function ($query) use ($q): void {
                $query->where('inventory_code', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('serial_number', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(fn (Asset $asset): array => [
                'id' => $asset->id,
                'inventory_code' => $asset->inventory_code,
                'name' => $asset->name,
                'serial_number' => $asset->serial_number,
                'status' => $asset->status->value,
                'unit_name' => $asset->unit?->name,
                'room_name' => $asset->room?->name,
                'subcategory_name' => $asset->subcategory?->name,
                'url' => route('assets.show', $asset),
            ])
            ->all();

        return response()->json(['results' => $results]);
    }

    /**
     * STAF_UNIT (without other broader roles) does not see acquisition value (AGENT 02).
     */
    private function canViewFinancialValue(User $user): bool
    {
        return $user->hasAnyRole([
            'SUPER_ADMIN',
            'ADMIN_ASET',
            'PENANGGUNG_JAWAB_UNIT',
            'TEKNISI_PEMELIHARAAN',
            'PEJABAT_PERSETUJUAN',
            'MANAJEMEN',
            'AUDITOR',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?int $excludeAssetId = null): array
    {
        return $this->assetService->masterFormOptions($excludeAssetId);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function allowedTechnicalTransitions(Asset $asset, User $user): array
    {
        if (! $user->can('updateTechnical', $asset)) {
            return [];
        }

        $targets = AssetStatusService::transitionMap()[$asset->status->value] ?? [];

        return collect($targets)
            ->filter(fn (AssetStatus $to): bool => in_array($to, [
                AssetStatus::SIAP_PAKAI,
                AssetStatus::DALAM_PERBAIKAN,
                AssetStatus::TIDAK_LAIK_PAKAI,
            ], true))
            ->map(fn (AssetStatus $to): array => [
                'value' => $to->value,
                'label' => $to->label(),
            ])
            ->values()
            ->all();
    }
}
