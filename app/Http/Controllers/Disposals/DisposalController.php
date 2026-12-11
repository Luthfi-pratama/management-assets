<?php

namespace App\Http\Controllers\Disposals;

use App\Enums\AssetStatus;
use App\Enums\DisposalFollowUpType;
use App\Enums\DisposalReasonType;
use App\Enums\DisposalStatus;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Attachment;
use App\Models\Disposal;
use App\Models\DisposalItem;
use App\Services\DisposalService;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DisposalController extends Controller
{
    public function __construct(
        private readonly DisposalService $disposalService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Disposal::class);

        $search = trim((string) $request->string('search', ''));
        $status = (string) $request->string('status', '');

        $query = Disposal::query()->with(['proposer', 'items.asset']);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhere('sk_number', 'like', "%{$search}%");
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $paginator = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Disposal $d) => [
                'id' => $d->id,
                'number' => $d->number,
                'reason_type' => $d->reason_type->value,
                'reason_type_label' => $d->reason_type->label(),
                'status' => $d->status->value,
                'status_label' => $d->status->label(),
                'items_count' => $d->items->count(),
                'total_value' => (float) $d->items->sum(fn ($i) => (float) ($i->asset?->acquisition_value ?? 0)),
                'proposer_name' => $d->proposer?->name,
                'sk_number' => $d->sk_number,
                'finalized_at' => $d->finalized_at?->toIso8601String(),
                'created_at' => $d->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Disposals/Index', [
            'disposals' => $paginator,
            'filters' => ['search' => $search, 'status' => $status],
            'options' => [
                'statuses' => collect(DisposalStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])->values(),
            ],
            'can' => [
                'propose' => $request->user()->can('propose', Disposal::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('propose', Disposal::class);

        $preselectedAssetId = $request->integer('asset_id');

        $assets = Asset::query()
            ->with(['unit', 'room', 'subcategory'])
            ->whereNull('cancelled_at')
            ->whereIn('status', [AssetStatus::SIAP_PAKAI->value, AssetStatus::TIDAK_LAIK_PAKAI->value])
            ->orderByDesc('condition')
            ->orderBy('name')
            ->get()
            ->map(fn (Asset $a) => [
                'id' => $a->id,
                'inventory_code' => $a->inventory_code,
                'name' => $a->name,
                'unit_name' => $a->unit?->name,
                'status' => $a->status->value,
                'condition' => $a->condition->value,
                'acquisition_value' => (float) $a->acquisition_value,
            ])
            ->values();

        return Inertia::render('Disposals/Create', [
            'assets' => $assets,
            'preselectedAssetId' => $preselectedAssetId ?: null,
            'options' => [
                'reason_types' => collect(DisposalReasonType::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()])->values(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('propose', Disposal::class);

        $validated = $request->validate([
            'asset_ids' => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['integer', 'exists:assets,id'],
            'reason_type' => ['required', Rule::enum(DisposalReasonType::class)],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [], [
            'asset_ids' => 'Daftar aset',
            'reason_type' => 'Kategori alasan',
            'description' => 'Deskripsi alasan',
            'attachment' => 'Lampiran pendukung',
        ]);

        $disposal = $this->disposalService->createDraft($request->user(), $validated, $request->file('attachment'));

        return redirect()
            ->route('disposals.show', $disposal->id)
            ->with('success', "Draf usulan penghapusan {$disposal->number} berhasil dibuat.");
    }

    public function show(Request $request, Disposal $disposal): Response
    {
        Gate::authorize('view', $disposal);

        $disposal->load([
            'proposer',
            'items.asset.unit',
            'items.asset.subcategory',
            'items.recommender',
            'items.attachments',
            'approvals.approver',
            'approvals.onBehalfOf',
            'attachments',
        ]);

        $user = $request->user();
        $canRecommend = $disposal->status === DisposalStatus::MENUNGGU_REKOMENDASI_TEKNIS
            && $user->can('recommend', Disposal::class);

        $allRecommended = $disposal->reason_type === DisposalReasonType::HILANG
            || $disposal->items->every(fn (DisposalItem $i) => trim((string) $i->technical_recommendation) !== '');

        $canSubmit = $user->can('propose', Disposal::class)
            && $allRecommended
            && ($disposal->status === DisposalStatus::MENUNGGU_REKOMENDASI_TEKNIS
                || ($disposal->status === DisposalStatus::DRAF && $disposal->reason_type === DisposalReasonType::HILANG));

        return Inertia::render('Disposals/Show', [
            'disposal' => [
                'id' => $disposal->id,
                'number' => $disposal->number,
                'reason_type' => $disposal->reason_type->value,
                'reason_type_label' => $disposal->reason_type->label(),
                'description' => $disposal->description,
                'status' => $disposal->status->value,
                'status_label' => $disposal->status->label(),
                'requires_management' => $disposal->requires_management,
                'proposer_name' => $disposal->proposer?->name,
                'sk_number' => $disposal->sk_number,
                'sk_date' => $disposal->sk_date?->format('Y-m-d'),
                'follow_up_type_label' => $disposal->follow_up_type?->label(),
                'follow_up_notes' => $disposal->follow_up_notes,
                'finalized_at' => $disposal->finalized_at?->toIso8601String(),
                'created_at' => $disposal->created_at?->toIso8601String(),
                'items' => $disposal->items->map(fn (DisposalItem $i) => [
                    'id' => $i->id,
                    'asset_id' => $i->asset_id,
                    'asset_code' => $i->asset?->inventory_code,
                    'asset_name' => $i->asset?->name,
                    'unit_name' => $i->asset?->unit?->name,
                    'asset_status' => $i->asset?->status->value,
                    'acquisition_value' => (float) ($i->asset?->acquisition_value ?? 0),
                    'book_value_at_proposal' => (float) $i->book_value_at_proposal,
                    'technical_recommendation' => $i->technical_recommendation,
                    'recommender_name' => $i->recommender?->name,
                    'recommended_at' => $i->recommended_at?->toIso8601String(),
                ])->values(),
                'approvals' => $disposal->approvals->map(fn ($a) => [
                    'id' => $a->id,
                    'step_label' => $a->step->label(),
                    'decision' => $a->decision->value,
                    'approver_name' => $a->approver?->name,
                    'on_behalf_of_name' => $a->onBehalfOf?->name,
                    'reason' => $a->reason,
                ])->values(),
                'attachments' => $disposal->attachments->map(fn (Attachment $a) => [
                    'id' => $a->id,
                    'original_name' => $a->original_name,
                    'download_url' => route('disposals.attachments.download', [$disposal->id, $a->id]),
                ])->values(),
            ],
            'options' => [
                'follow_up_types' => collect(DisposalFollowUpType::cases())->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()])->values(),
            ],
            'can' => [
                'request_recommendations' => $disposal->status === DisposalStatus::DRAF && $user->can('propose', Disposal::class),
                'recommend' => $canRecommend,
                'submit' => $canSubmit,
                'finalize' => $disposal->status === DisposalStatus::DISETUJUI && $disposal->finalized_at === null && $user->can('propose', Disposal::class),
            ],
        ]);
    }

    public function requestRecommendations(Request $request, Disposal $disposal): RedirectResponse
    {
        Gate::authorize('propose', Disposal::class);

        $this->disposalService->requestRecommendations($disposal, $request->user());

        return back()->with('success', 'Permintaan rekomendasi teknis telah dikirim ke teknisi.');
    }

    public function recommendItem(Request $request, Disposal $disposal, DisposalItem $item): RedirectResponse
    {
        Gate::authorize('recommend', Disposal::class);

        if ((int) $item->disposal_id !== (int) $disposal->id) {
            abort(404);
        }

        $validated = $request->validate([
            'technical_recommendation' => ['required', 'string', 'min:20', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [], [
            'technical_recommendation' => 'Rekomendasi teknis',
        ]);

        $this->disposalService->recommendItem($item, $request->user(), $validated['technical_recommendation'], $request->file('attachment'));

        return back()->with('success', 'Rekomendasi teknis berhasil disimpan.');
    }

    public function submit(Request $request, Disposal $disposal): RedirectResponse
    {
        Gate::authorize('propose', Disposal::class);

        $this->disposalService->submit($disposal, $request->user());

        return back()->with('success', 'Usulan penghapusan berhasil diajukan untuk persetujuan.');
    }

    public function finalize(Request $request, Disposal $disposal): RedirectResponse
    {
        Gate::authorize('propose', Disposal::class);

        $validated = $request->validate([
            'sk_number' => ['required', 'string', 'max:100'],
            'sk_date' => ['required', 'date'],
            'follow_up_type' => ['required', Rule::enum(DisposalFollowUpType::class)],
            'follow_up_notes' => ['nullable', 'string', 'max:1000'],
            'sk_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [], [
            'sk_number' => 'Nomor SK Penghapusan',
            'sk_date' => 'Tanggal SK',
            'follow_up_type' => 'Bentuk tindak lanjut',
            'sk_file' => 'Dokumen SK',
        ]);

        $this->disposalService->finalizeWithSk($disposal, $request->user(), $validated, $request->file('sk_file'));

        return back()->with('success', 'SK Penghapusan dicatat dan aset resmi berstatus Dihapuskan.');
    }

    public function beritaAcara(Disposal $disposal): HttpResponse
    {
        Gate::authorize('view', $disposal);

        $disposal->load(['items.asset.unit', 'proposer']);

        $pdf = Pdf::loadView('pdf.disposal-ba', [
            'disposal' => $disposal,
            'orgName' => (string) Settings::get('organization.name', 'RSUD'),
            'orgAddress' => (string) Settings::get('organization.address', ''),
        ]);

        return $pdf->download('BA-Penghapusan-'.str_replace('/', '-', $disposal->number).'.pdf');
    }

    public function downloadAttachment(Disposal $disposal, Attachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $disposal);

        if ($attachment->attachable_type !== $disposal->getMorphClass() || (int) $attachment->attachable_id !== (int) $disposal->id) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($attachment->path)) {
            abort(404);
        }

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
