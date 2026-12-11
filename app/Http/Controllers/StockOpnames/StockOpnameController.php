<?php

namespace App\Http\Controllers\StockOpnames;

use App\Enums\AssetCondition;
use App\Enums\StockOpnameFollowUp;
use App\Enums\StockOpnameItemResult;
use App\Enums\StockOpnameStatus;
use App\Exports\StockOpnameExport;
use App\Http\Controllers\Controller;
use App\Models\AssetCategory;
use App\Models\Room;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Unit;
use App\Services\StockOpnameService;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StockOpnameController extends Controller
{
    public function __construct(
        private readonly StockOpnameService $stockOpnameService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', StockOpname::class);

        $user = $request->user();
        $search = trim((string) $request->string('search', ''));
        $status = (string) $request->string('status', '');

        $query = StockOpname::query()
            ->visibleTo($user)
            ->with('creator')
            ->withCount([
                'items',
                'items as checked_count' => fn ($q) => $q->where('result', '!=', StockOpnameItemResult::BELUM_DICEK->value),
            ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $paginator = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (StockOpname $so) => [
                'id' => $so->id,
                'number' => $so->number,
                'name' => $so->name,
                'period_start' => $so->period_start?->format('Y-m-d'),
                'period_end' => $so->period_end?->format('Y-m-d'),
                'status' => $so->status->value,
                'status_label' => $so->status->label(),
                'items_count' => $so->items_count,
                'checked_count' => $so->checked_count,
                'progress_pct' => $so->items_count > 0 ? (int) round(($so->checked_count / $so->items_count) * 100) : 0,
                'creator_name' => $so->creator?->name,
            ]);

        return Inertia::render('StockOpnames/Index', [
            'opnames' => $paginator,
            'filters' => ['search' => $search, 'status' => $status],
            'options' => [
                'statuses' => collect(StockOpnameStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])->values(),
            ],
            'can' => [
                'manage' => $user->can('manage', StockOpname::class),
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('manage', StockOpname::class);

        return Inertia::render('StockOpnames/Create', [
            'units' => Unit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['value' => $u->id, 'label' => $u->name])->values(),
            'rooms' => Room::query()->with('unit')->where('is_active', true)->orderBy('name')->get()->map(fn ($r) => ['value' => $r->id, 'label' => "{$r->name} ({$r->unit?->name})"])->values(),
            'categories' => AssetCategory::query()->orderBy('name')->get(['id', 'name'])->map(fn ($c) => ['value' => $c->id, 'label' => $c->name])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage', StockOpname::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'unit_ids' => ['nullable', 'array'],
            'unit_ids.*' => ['integer', 'exists:units,id'],
            'room_ids' => ['nullable', 'array'],
            'room_ids.*' => ['integer', 'exists:rooms,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:asset_categories,id'],
        ], [], [
            'name' => 'Nama sesi opname',
            'period_start' => 'Tanggal mulai',
            'period_end' => 'Tanggal selesai',
        ]);

        $opname = $this->stockOpnameService->create($request->user(), [
            'name' => $validated['name'],
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'scope' => [
                'unit_ids' => $validated['unit_ids'] ?? [],
                'room_ids' => $validated['room_ids'] ?? [],
                'category_ids' => $validated['category_ids'] ?? [],
            ],
        ]);

        return redirect()
            ->route('stock-opnames.show', $opname->id)
            ->with('success', "Sesi stock opname {$opname->number} dibuat.");
    }

    public function show(Request $request, StockOpname $stockOpname): Response
    {
        Gate::authorize('view', $stockOpname);

        $user = $request->user();
        $resultFilter = (string) $request->string('result', '');

        $stockOpname->load(['creator', 'closer', 'signer', 'findings.room', 'findings.creator']);

        $allItems = $stockOpname->items()->with(['asset.unit', 'expectedRoom', 'foundRoom', 'checker'])->get();

        $summary = [
            'total' => $allItems->count(),
            'belum_dicek' => $allItems->where('result', StockOpnameItemResult::BELUM_DICEK)->count(),
            'sesuai' => $allItems->where('result', StockOpnameItemResult::SESUAI)->count(),
            'lokasi_lain' => $allItems->where('result', StockOpnameItemResult::LOKASI_LAIN)->count(),
            'tidak_ditemukan' => $allItems->where('result', StockOpnameItemResult::TIDAK_DITEMUKAN)->count(),
            'findings' => $stockOpname->findings->count(),
        ];

        $filteredItems = $resultFilter !== ''
            ? $allItems->filter(fn (StockOpnameItem $i) => $i->result->value === $resultFilter)->values()
            : $allItems;

        return Inertia::render('StockOpnames/Show', [
            'opname' => [
                'id' => $stockOpname->id,
                'number' => $stockOpname->number,
                'name' => $stockOpname->name,
                'period_start' => $stockOpname->period_start?->format('Y-m-d'),
                'period_end' => $stockOpname->period_end?->format('Y-m-d'),
                'status' => $stockOpname->status->value,
                'status_label' => $stockOpname->status->label(),
                'creator_name' => $stockOpname->creator?->name,
                'closer_name' => $stockOpname->closer?->name,
                'closed_at' => $stockOpname->closed_at?->toIso8601String(),
                'signer_name' => $stockOpname->signer?->name,
                'signed_at' => $stockOpname->signed_at?->toIso8601String(),
            ],
            'summary' => $summary,
            'items' => $filteredItems->map(fn (StockOpnameItem $i) => [
                'id' => $i->id,
                'asset_id' => $i->asset_id,
                'asset_code' => $i->asset?->inventory_code,
                'asset_name' => $i->asset?->name,
                'unit_name' => $i->asset?->unit?->name,
                'expected_room_name' => $i->expectedRoom?->name,
                'found_room_name' => $i->foundRoom?->name,
                'result' => $i->result->value,
                'result_label' => $i->result->label(),
                'condition_found' => $i->condition_found?->value,
                'condition_found_label' => $i->condition_found?->label(),
                'label_ok' => $i->label_ok,
                'checker_name' => $i->checker?->name,
                'checked_at' => $i->checked_at?->toIso8601String(),
                'follow_up' => $i->follow_up->value,
                'follow_up_label' => $i->follow_up->label(),
                'follow_up_ref' => $i->follow_up_ref,
            ])->values(),
            'findings' => $stockOpname->findings->map(fn ($f) => [
                'id' => $f->id,
                'room_name' => $f->room?->name,
                'description' => $f->description,
                'creator_name' => $f->creator?->name,
                'created_at' => $f->created_at?->toIso8601String(),
            ])->values(),
            'filters' => ['result' => $resultFilter],
            'options' => [
                'results' => collect(StockOpnameItemResult::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()])->values(),
                'follow_ups' => collect(StockOpnameFollowUp::cases())->map(fn ($f) => ['value' => $f->value, 'label' => $f->label()])->values(),
            ],
            'can' => [
                'start' => $stockOpname->status === StockOpnameStatus::DRAF && $user->can('manage', StockOpname::class),
                'check' => $stockOpname->status === StockOpnameStatus::BERJALAN && $user->can('check', $stockOpname),
                'reconcile' => $stockOpname->status === StockOpnameStatus::BERJALAN && $user->can('manage', StockOpname::class),
                'follow_up' => $stockOpname->status === StockOpnameStatus::REKONSILIASI && $user->can('manage', StockOpname::class),
                'close' => $stockOpname->status === StockOpnameStatus::REKONSILIASI && $user->can('manage', StockOpname::class),
                'sign' => $stockOpname->status === StockOpnameStatus::DITUTUP && $stockOpname->signed_at === null && $user->can('sign', $stockOpname),
            ],
        ]);
    }

    public function start(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('manage', StockOpname::class);

        $this->stockOpnameService->start($stockOpname, $request->user());

        return back()->with('success', 'Sesi stock opname dimulai dan snapshot aset telah dibuat.');
    }

    public function scan(Request $request, StockOpname $stockOpname): Response
    {
        Gate::authorize('check', $stockOpname);

        $user = $request->user();
        $roomsQuery = Room::query()->with('unit')->where('is_active', true)->orderBy('name');
        if (! $user->can('asset.view_all')) {
            $unitIds = $user->units()->pluck('units.id')->all();
            $roomsQuery->whereIn('unit_id', $unitIds === [] ? [-1] : $unitIds);
        }

        $totalCount = $stockOpname->items()->count();
        $checkedCount = $stockOpname->items()->where('result', '!=', StockOpnameItemResult::BELUM_DICEK->value)->count();

        return Inertia::render('StockOpnames/Scan', [
            'opname' => [
                'id' => $stockOpname->id,
                'number' => $stockOpname->number,
                'name' => $stockOpname->name,
                'status' => $stockOpname->status->value,
                'total_count' => $totalCount,
                'checked_count' => $checkedCount,
            ],
            'rooms' => $roomsQuery->get()->map(fn (Room $r) => [
                'value' => (string) $r->id,
                'label' => "{$r->name} ({$r->unit?->name})",
            ])->values(),
            'conditions' => collect(AssetCondition::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values(),
        ]);
    }

    public function check(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('check', $stockOpname);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255'],
            'found_room_id' => ['required', 'integer', 'exists:rooms,id'],
            'condition_found' => ['required', Rule::enum(AssetCondition::class)],
            'label_ok' => ['required', 'boolean'],
        ], [], [
            'code' => 'Kode inventaris',
            'found_room_id' => 'Ruangan pemindaian',
            'condition_found' => 'Kondisi fisik',
        ]);

        $item = $this->stockOpnameService->checkItem(
            $stockOpname,
            $request->user(),
            $validated['code'],
            (int) $validated['found_room_id'],
            AssetCondition::from((string) $validated['condition_found']),
            (bool) $validated['label_ok'],
        );

        return back()->with('success', "Aset {$item->asset?->inventory_code} tercatat ({$item->result->label()}).");
    }

    public function storeFinding(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('check', $stockOpname);

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'description' => ['required', 'string', 'min:5', 'max:1000'],
            'photo' => ['nullable', 'file', 'image', 'max:10240'],
        ]);

        $this->stockOpnameService->addFinding(
            $stockOpname,
            $request->user(),
            (int) $validated['room_id'],
            $validated['description'],
            $request->file('photo'),
        );

        return back()->with('success', 'Temuan aset tanpa label berhasil dicatat.');
    }

    public function reconcile(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('manage', StockOpname::class);

        $this->stockOpnameService->startReconciliation($stockOpname, $request->user());

        return back()->with('success', 'Sesi masuk tahap Rekonsiliasi.');
    }

    public function followUp(Request $request, StockOpname $stockOpname, StockOpnameItem $item): RedirectResponse
    {
        Gate::authorize('manage', StockOpname::class);

        if ((int) $item->stock_opname_id !== (int) $stockOpname->id) {
            abort(404);
        }

        $validated = $request->validate([
            'follow_up' => ['required', Rule::enum(StockOpnameFollowUp::class)],
            'update_condition' => ['nullable', 'boolean'],
        ]);

        $this->stockOpnameService->setFollowUp(
            $item,
            $request->user(),
            StockOpnameFollowUp::from((string) $validated['follow_up']),
            (bool) ($validated['update_condition'] ?? false),
        );

        return back()->with('success', 'Tindak lanjut item berhasil disimpan.');
    }

    public function close(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('manage', StockOpname::class);

        $this->stockOpnameService->close($stockOpname, $request->user());

        return back()->with('success', 'Sesi stock opname berhasil ditutup.');
    }

    public function sign(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('sign', $stockOpname);

        $this->stockOpnameService->sign($stockOpname, $request->user());

        return back()->with('success', 'Berita Acara Stock Opname telah ditandatangani.');
    }

    public function beritaAcara(StockOpname $stockOpname): HttpResponse
    {
        Gate::authorize('view', $stockOpname);

        $stockOpname->load(['items.asset', 'items.expectedRoom', 'items.foundRoom', 'findings', 'signer']);

        $summary = [
            'total' => $stockOpname->items->count(),
            'sesuai' => $stockOpname->items->where('result', StockOpnameItemResult::SESUAI)->count(),
            'lokasi_lain' => $stockOpname->items->where('result', StockOpnameItemResult::LOKASI_LAIN)->count(),
            'tidak_ditemukan' => $stockOpname->items->where('result', StockOpnameItemResult::TIDAK_DITEMUKAN)->count(),
            'findings' => $stockOpname->findings->count(),
        ];

        $pdf = Pdf::loadView('pdf.stock-opname-ba', [
            'opname' => $stockOpname,
            'summary' => $summary,
            'orgName' => (string) Settings::get('organization.name', 'RSUD'),
            'orgAddress' => (string) Settings::get('organization.address', ''),
        ]);

        return $pdf->download('BA-Opname-'.str_replace('/', '-', $stockOpname->number).'.pdf');
    }

    public function exportExcel(StockOpname $stockOpname): BinaryFileResponse
    {
        Gate::authorize('view', $stockOpname);

        return Excel::download(
            new StockOpnameExport($stockOpname),
            'Opname-'.str_replace('/', '-', $stockOpname->number).'.xlsx',
        );
    }
}
