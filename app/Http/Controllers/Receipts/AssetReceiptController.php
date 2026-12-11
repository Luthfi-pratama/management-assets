<?php

namespace App\Http\Controllers\Receipts;

use App\Enums\AssetReceiptStatus;
use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Enums\FunctionTestResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\Receipts\FunctionTestRequest;
use App\Http\Requests\Receipts\ReturnReceiptItemRequest;
use App\Http\Requests\Receipts\StoreAssetReceiptRequest;
use App\Http\Requests\Receipts\StoreReceiptBastRequest;
use App\Http\Requests\Receipts\UpdateAssetReceiptRequest;
use App\Models\Asset;
use App\Models\AssetReceipt;
use App\Models\AssetReceiptItem;
use App\Models\User;
use App\Services\AssetReceiptService;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AssetReceiptController extends Controller
{
    public function __construct(
        private readonly AssetReceiptService $receiptService,
        private readonly AssetService $assetService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AssetReceipt::class);

        $user = $request->user();

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', 'all'),
        ];

        $visibleUnitIds = $this->restrictedUnitIds($user);
        $scopeItems = function ($q) use ($visibleUnitIds): void {
            if ($visibleUnitIds !== null) {
                $q->whereHas('asset', fn ($assetQuery) => $assetQuery->whereIn('unit_id', $visibleUnitIds));
            }
        };

        $query = AssetReceipt::query()
            ->visibleTo($user)
            ->with(['vendor:id,name', 'fundingSource:id,code,name'])
            ->withCount([
                'items' => $scopeItems,
                'items as confirmed_items_count' => function ($q) use ($scopeItems): void {
                    $scopeItems($q);
                    $q->whereNotNull('confirmed_at');
                },
                'items as function_test_items_count' => function ($q) use ($scopeItems): void {
                    $scopeItems($q);
                    $q->where('requires_function_test', true);
                },
            ]);

        if ($filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhere('bast_number', 'like', "%{$search}%")
                    ->orWhere('contract_number', 'like', "%{$search}%");
            });
        }

        if ($filters['status'] !== 'all' && AssetReceiptStatus::tryFrom($filters['status']) !== null) {
            $query->where('status', $filters['status']);
        }

        $receipts = $query
            ->orderByDesc('received_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AssetReceipt $receipt): array => [
                'id' => $receipt->id,
                'number' => $receipt->number,
                'bast_number' => $receipt->bast_number,
                'received_on' => $receipt->received_on?->format('Y-m-d'),
                'vendor_name' => $receipt->vendor?->name ?? '-',
                'funding_source_code' => $receipt->fundingSource?->code ?? '-',
                'contract_number' => $receipt->contract_number,
                'items_count' => $receipt->items_count,
                'confirmed_items_count' => $receipt->confirmed_items_count,
                'function_test_items_count' => $receipt->function_test_items_count,
                'status' => $receipt->status->value,
            ]);

        return Inertia::render('Receipts/Index', [
            'receipts' => $receipts,
            'filters' => $filters,
            'statusOptions' => collect(AssetReceiptStatus::cases())->map(fn (AssetReceiptStatus $s): array => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->all(),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', AssetReceipt::class);

        return Inertia::render('Receipts/Create', [
            'formOptions' => $this->formOptions(),
        ]);
    }

    public function store(StoreAssetReceiptRequest $request): RedirectResponse
    {
        $receipt = $this->receiptService->create(
            $request->validated(),
            $request->user(),
            $request->file('bast_file'),
        );

        return redirect()
            ->route('receipts.show', $receipt)
            ->with('success', "Dokumen penerimaan {$receipt->number} berhasil dibuat sebagai Draf.");
    }

    public function show(Request $request, AssetReceipt $receipt): Response
    {
        Gate::authorize('view', $receipt);

        $user = $request->user();
        $canViewValue = $this->canViewFinancialValue($user);

        $receipt->load([
            'vendor',
            'fundingSource',
            'creator',
            'attachments.uploader',
            'items.asset.subcategory.category',
            'items.asset.brand',
            'items.asset.room',
            'items.asset.unit',
            'items.tester',
            'items.confirmer',
            'items.returner',
            'items.attachments.uploader',
        ]);

        $visibleUnitIds = $this->restrictedUnitIds($user);
        $visibleItems = $visibleUnitIds === null
            ? $receipt->items
            : $receipt->items
                ->filter(fn (AssetReceiptItem $item): bool => in_array((int) $item->asset?->unit_id, $visibleUnitIds, true))
                ->values();

        return Inertia::render('Receipts/Show', [
            'receipt' => [
                'id' => $receipt->id,
                'number' => $receipt->number,
                'bast_number' => $receipt->bast_number,
                'received_on' => $receipt->received_on?->format('Y-m-d'),
                'vendor_name' => $receipt->vendor?->name ?? '-',
                'funding_source_name' => $receipt->fundingSource ? "{$receipt->fundingSource->code} — {$receipt->fundingSource->name}" : '-',
                'contract_number' => $receipt->contract_number,
                'notes' => $receipt->notes,
                'status' => $receipt->status->value,
                'created_by_name' => $receipt->creator?->name,
                'created_at' => $receipt->created_at?->toIso8601String(),
                'has_function_test_items' => $visibleItems->contains('requires_function_test', true),
                'attachments' => $receipt->attachments->map(fn ($attachment): array => [
                    'id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                    'mime' => $attachment->mime,
                    'size' => $attachment->size,
                    'uploaded_by' => $attachment->uploader?->name,
                    'created_at' => $attachment->created_at?->toIso8601String(),
                    'download_url' => route('attachments.download', $attachment),
                ])->all(),
                'items' => $visibleItems->map(function (AssetReceiptItem $item) use ($user, $receipt, $canViewValue): array {
                    $asset = $item->asset;

                    return [
                        'id' => $item->id,
                        'asset_id' => $item->asset_id,
                        'inventory_code' => $asset?->inventory_code ?? '-',
                        'asset_name' => $asset?->name ?? '-',
                        'subcategory_name' => $asset?->subcategory?->name ?? '-',
                        'category_name' => $asset?->subcategory?->category?->name ?? '-',
                        'brand_model' => trim(($asset?->brand?->name ?? '').' '.($asset?->model ?? '')),
                        'serial_number' => $asset?->serial_number,
                        'unit_name' => $asset?->unit?->name ?? '-',
                        'room_name' => $asset?->room?->name ?? '-',
                        'asset_status' => $asset?->status->value ?? AssetStatus::TERDAFTAR_DRAFT->value,
                        'acquisition_value' => $canViewValue && $asset !== null ? (float) $asset->acquisition_value : null,
                        'requires_function_test' => $item->requires_function_test,
                        'function_test_result' => $item->function_test_result?->value,
                        'function_test_notes' => $item->function_test_notes,
                        'tested_by_name' => $item->tester?->name,
                        'tested_at' => $item->tested_at?->toIso8601String(),
                        'confirmed_by_name' => $item->confirmer?->name,
                        'confirmed_at' => $item->confirmed_at?->toIso8601String(),
                        'returned_by_name' => $item->returner?->name,
                        'returned_at' => $item->returned_at?->toIso8601String(),
                        'return_reason' => $item->return_reason,
                        'attachments' => $item->attachments->map(fn ($attachment): array => [
                            'id' => $attachment->id,
                            'original_name' => $attachment->original_name,
                            'size' => $attachment->size,
                            'download_url' => route('attachments.download', $attachment),
                        ])->all(),
                        'can_function_test' => $user->can('functionTest', [$receipt, $item]),
                        'can_confirm' => $user->can('confirmItem', [$receipt, $item]) && $item->canBeConfirmed(),
                        'can_return' => $user->can('returnItem', [$receipt, $item]),
                    ];
                })->all(),
            ],
            'canViewValue' => $canViewValue,
            'can' => [
                'update' => $user->can('update', $receipt),
                'submit' => $user->can('submit', $receipt),
                'upload_bast' => $user->can('uploadBast', $receipt),
            ],
            'functionTestResults' => collect(FunctionTestResult::cases())->map(fn (FunctionTestResult $r): array => [
                'value' => $r->value,
                'label' => $r->label(),
            ])->all(),
        ]);
    }

    public function edit(AssetReceipt $receipt): Response
    {
        Gate::authorize('update', $receipt);

        $receipt->load([
            'items.asset.subcategory.category',
            'items.asset.room',
            'items.asset.unit',
            'items.asset.brand',
        ]);

        return Inertia::render('Receipts/Edit', [
            'receipt' => [
                'id' => $receipt->id,
                'number' => $receipt->number,
                'bast_number' => $receipt->bast_number,
                'received_on' => $receipt->received_on?->format('Y-m-d') ?? '',
                'vendor_id' => (string) $receipt->vendor_id,
                'funding_source_id' => (string) $receipt->funding_source_id,
                'contract_number' => $receipt->contract_number ?? '',
                'notes' => $receipt->notes ?? '',
                'existing_asset_ids' => $receipt->items->pluck('asset_id')->map(fn (int $id): string => (string) $id)->all(),
            ],
            'formOptions' => $this->formOptions($receipt->id),
        ]);
    }

    public function update(UpdateAssetReceiptRequest $request, AssetReceipt $receipt): RedirectResponse
    {
        $updated = $this->receiptService->update(
            $receipt,
            $request->validated(),
            $request->user(),
            $request->file('bast_file'),
        );

        return redirect()
            ->route('receipts.show', $updated)
            ->with('success', "Dokumen penerimaan {$updated->number} berhasil diperbarui.");
    }

    public function submit(Request $request, AssetReceipt $receipt): RedirectResponse
    {
        Gate::authorize('submit', $receipt);

        $updated = $this->receiptService->submit($receipt, $request->user());

        return back()->with('success', "Penerimaan {$updated->number} diajukan ({$updated->status->label()}).");
    }

    public function uploadBast(StoreReceiptBastRequest $request, AssetReceipt $receipt): RedirectResponse
    {
        Gate::authorize('uploadBast', $receipt);

        $this->receiptService->storeAttachment(
            $receipt,
            AttachmentCategory::BAST,
            $request->file('file'),
            $request->user(),
        );

        return back()->with('success', 'Dokumen BAST berhasil diunggah.');
    }

    public function functionTest(
        FunctionTestRequest $request,
        AssetReceipt $receipt,
        AssetReceiptItem $item,
    ): RedirectResponse {
        $this->receiptService->recordFunctionTest(
            $receipt,
            $item,
            $request->validated(),
            $request->user(),
            $request->file('attachment'),
        );

        return back()->with('success', 'Hasil uji fungsi berhasil disimpan.');
    }

    public function confirmItem(
        Request $request,
        AssetReceipt $receipt,
        AssetReceiptItem $item,
    ): RedirectResponse {
        Gate::authorize('confirmItem', [$receipt, $item]);

        $this->receiptService->confirmItem($receipt, $item, $request->user());

        return back()->with('success', "Aset {$item->asset?->inventory_code} dikonfirmasi dan berstatus Siap Pakai.");
    }

    public function returnItem(
        ReturnReceiptItemRequest $request,
        AssetReceipt $receipt,
        AssetReceiptItem $item,
    ): RedirectResponse {
        $this->receiptService->returnItem($receipt, $item, $request->user(), $request->validated('reason'));

        return back()->with('success', "Aset {$item->asset?->inventory_code} diretur ke vendor dan draf asetnya dibatalkan.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?int $editingReceiptId = null): array
    {
        $master = $this->assetService->masterFormOptions();

        $draftAssets = Asset::query()
            ->with(['subcategory.category', 'room', 'unit', 'brand'])
            ->where('status', AssetStatus::TERDAFTAR_DRAFT->value)
            ->whereNull('cancelled_at')
            ->whereDoesntHave('receiptItems', function ($q) use ($editingReceiptId): void {
                if ($editingReceiptId !== null) {
                    $q->where('receipt_id', '!=', $editingReceiptId);
                }
            })
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(fn (Asset $asset): array => [
                'id' => $asset->id,
                'value' => (string) $asset->id,
                'inventory_code' => $asset->inventory_code,
                'name' => $asset->name,
                'subcategory_name' => $asset->subcategory?->name ?? '-',
                'category_name' => $asset->subcategory?->category?->name ?? '-',
                'brand_model' => trim(($asset->brand?->name ?? '').' '.$asset->model),
                'room_name' => $asset->room?->name ?? '-',
                'unit_name' => $asset->unit?->name ?? '-',
                'requires_function_test' => $asset->requiresFunctionTest(),
                'acquisition_value' => (float) $asset->acquisition_value,
            ])
            ->all();

        return array_merge($master, [
            'draftAssets' => $draftAssets,
        ]);
    }

    /**
     * Unit IDs the user is limited to, or null when the user may see every unit (review 03-01).
     *
     * @return list<int>|null
     */
    private function restrictedUnitIds(User $user): ?array
    {
        if ($user->can('asset.view_all')) {
            return null;
        }

        return $user->units()->pluck('units.id')->map(fn ($id): int => (int) $id)->all();
    }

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
}
