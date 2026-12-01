<?php

namespace App\Http\Controllers\Assets;

use App\Enums\AssetCondition;
use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Enums\ReasonContext;
use App\Exceptions\InvalidAssetTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\CancelAssetRequest;
use App\Http\Requests\Assets\StoreAssetRequest;
use App\Http\Requests\Assets\UpdateAssetRequest;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetSubcategory;
use App\Models\BmdCode;
use App\Models\Brand;
use App\Models\FundingSource;
use App\Models\ReasonTemplate;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AssetService;
use App\Services\AssetStatusService;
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
            'cancelled' => (string) $request->query('cancelled', 'exclude'),
        ];

        $query = Asset::query()
            ->visibleTo($user)
            ->with(['subcategory.category', 'room.unit', 'brand']);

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
        ]);

        $qrUrl = rtrim((string) config('app.url'), '/').'/a/'.rawurlencode($asset->inventory_code);
        $qrSvg = (string) QrCode::format('svg')->size(140)->margin(0)->generate($qrUrl);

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
            ],
            'canViewValue' => $canViewValue,
            'can' => [
                'update' => $user->can('update', $asset),
                'validate' => $user->can('validate', $asset),
                'cancel' => $user->can('cancel', $asset),
                'print_label' => $user->can('printLabel', Asset::class),
                'upload_attachment' => $user->can('uploadAttachment', $asset),
                'update_technical' => $user->can('updateTechnical', $asset),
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
        return [
            'subcategories' => AssetSubcategory::query()
                ->with('category')
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (AssetSubcategory $sub): array => [
                    'value' => (string) $sub->id,
                    'label' => "{$sub->name} ({$sub->category->name})",
                    'category_name' => $sub->category->name,
                    'category_code' => $sub->category->code,
                    'default_useful_life_months' => $sub->default_useful_life_months,
                    'requires_calibration' => $sub->requires_calibration,
                ])
                ->all(),
            'bmdCodes' => BmdCode::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->get()
                ->map(fn (BmdCode $b): array => [
                    'value' => (string) $b->id,
                    'label' => "{$b->code} — {$b->name}",
                ])
                ->all(),
            'brands' => Brand::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Brand $b): array => [
                    'value' => (string) $b->id,
                    'label' => $b->name,
                ])
                ->all(),
            'rooms' => Room::query()
                ->with(['unit', 'floor.building'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Room $r): array => [
                    'value' => (string) $r->id,
                    'label' => "{$r->name} ({$r->unit->code})",
                    'unit_id' => (string) $r->unit_id,
                    'unit_name' => $r->unit->name,
                ])
                ->all(),
            'units' => Unit::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Unit $u): array => [
                    'value' => (string) $u->id,
                    'label' => $u->name,
                ])
                ->all(),
            'fundingSources' => FundingSource::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (FundingSource $f): array => [
                    'value' => (string) $f->id,
                    'label' => "{$f->code} — {$f->name}",
                ])
                ->all(),
            'vendors' => Vendor::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn (Vendor $v): array => [
                    'value' => (string) $v->id,
                    'label' => $v->name,
                ])
                ->all(),
            'parentAssets' => Asset::query()
                ->whereNull('cancelled_at')
                ->where('status', '!=', AssetStatus::DIHAPUSKAN->value)
                ->when($excludeAssetId, fn ($q) => $q->whereKeyNot($excludeAssetId))
                ->orderBy('inventory_code')
                ->limit(200)
                ->get(['id', 'inventory_code', 'name'])
                ->map(fn (Asset $a): array => [
                    'value' => (string) $a->id,
                    'label' => "{$a->inventory_code} — {$a->name}",
                ])
                ->all(),
            'capitalizationThreshold' => (int) Settings::get('asset.capitalization_threshold'),
            'codeFormat' => (string) Settings::get('asset.inventory_code_format'),
        ];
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
