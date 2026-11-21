<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\MasterDataRequest;
use App\Support\MasterData\MasterDataRegistry;
use App\Support\MasterData\MasterResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One controller for every master data type (PRD FR-01.3). There is deliberately no
 * destroy action: records are switched off with `is_active` instead of deleted.
 */
class MasterDataController extends Controller
{
    public function home(): RedirectResponse
    {
        return redirect()->route('master-data.index', MasterDataRegistry::all()[0]->key());
    }

    public function index(Request $request, string $resource): Response
    {
        $definition = MasterDataRegistry::find($resource);
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        $rows = $definition->query()
            ->when($search !== '', fn (Builder $query) => $this->applySearch($query, $definition, $search))
            ->when($definition->hasActiveFlag() && in_array($status, ['active', 'inactive'], true),
                fn (Builder $query) => $query->where('is_active', $status === 'active'))
            ->paginate(15)
            ->withQueryString()
            ->through(fn ($record) => $definition->toRow($record));

        return Inertia::render('MasterData/Index', [
            'resources' => collect(MasterDataRegistry::all())
                ->map(fn (MasterResource $item) => ['key' => $item->key(), 'label' => $item->label()])
                ->all(),
            'resource' => $definition->meta(),
            'rows' => $rows,
            'filters' => ['q' => $search, 'status' => $status],
            'canManage' => $request->user()->can('master.manage'),
        ]);
    }

    public function store(MasterDataRequest $request, string $resource): RedirectResponse
    {
        $definition = $request->resource();
        abort_unless($definition->canCreate(), 403, "{$definition->singularLabel()} tidak dapat ditambah.");

        $definition->model()::query()->create($definition->prepare($request->validated()));

        return back()->with('success', "{$definition->singularLabel()} berhasil ditambahkan.");
    }

    public function update(MasterDataRequest $request, string $resource, int $id): RedirectResponse
    {
        $definition = $request->resource();

        $request->record()->update($definition->prepare($request->validated()));

        return back()->with('success', "{$definition->singularLabel()} berhasil diperbarui.");
    }

    private function applySearch(Builder $query, MasterResource $definition, string $search): void
    {
        $query->where(function (Builder $query) use ($definition, $search) {
            foreach ($definition->searchColumns() as $column) {
                $query->orWhere($column, 'like', "%{$search}%");
            }
        });
    }
}
