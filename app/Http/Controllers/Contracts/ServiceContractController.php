<?php

namespace App\Http\Controllers\Contracts;

use App\Enums\AssetStatus;
use App\Enums\AttachmentCategory;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Attachment;
use App\Models\ServiceContract;
use App\Models\Vendor;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceContractController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ServiceContract::class);

        $search = trim((string) $request->string('search', ''));
        $status = (string) $request->string('status', '');
        $today = now('Asia/Jakarta')->toDateString();
        $warnEnd = now('Asia/Jakarta')->addDays((int) Settings::get('warranty.warning_days', 60))->toDateString();

        $query = ServiceContract::query()
            ->with(['vendor'])
            ->withCount('assets');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhere('scope', 'like', "%{$search}%")
                    ->orWhereHas('vendor', fn ($vq) => $vq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true)->whereDate('ends_on', '>=', $today);
        } elseif ($status === 'expiring') {
            $query->where('is_active', true)->whereDate('ends_on', '>=', $today)->whereDate('ends_on', '<=', $warnEnd);
        } elseif ($status === 'expired') {
            $query->where(function ($q) use ($today): void {
                $q->where('is_active', false)->orWhereDate('ends_on', '<', $today);
            });
        }

        $paginator = $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ServiceContract $c) => [
                'id' => $c->id,
                'number' => $c->number,
                'vendor_name' => $c->vendor?->name,
                'starts_on' => $c->starts_on?->format('Y-m-d'),
                'ends_on' => $c->ends_on?->format('Y-m-d'),
                'scope' => $c->scope,
                'value' => (float) $c->value,
                'assets_count' => $c->assets_count,
                'is_active' => $c->is_active,
                'state' => ! $c->is_active || ($c->ends_on && $c->ends_on->format('Y-m-d') < $today)
                    ? 'expired'
                    : ($c->ends_on && $c->ends_on->format('Y-m-d') <= $warnEnd ? 'expiring' : 'active'),
            ]);

        $expiringAssets = Asset::query()
            ->visibleTo($request->user())
            ->with('unit')
            ->whereNull('cancelled_at')
            ->where('status', '!=', AssetStatus::DIHAPUSKAN->value)
            ->whereNotNull('warranty_ends_on')
            ->whereDate('warranty_ends_on', '>=', $today)
            ->whereDate('warranty_ends_on', '<=', $warnEnd)
            ->orderBy('warranty_ends_on')
            ->limit(20)
            ->get()
            ->map(fn (Asset $a) => [
                'id' => $a->id,
                'inventory_code' => $a->inventory_code,
                'name' => $a->name,
                'unit_name' => $a->unit?->name,
                'warranty_ends_on' => $a->warranty_ends_on?->format('Y-m-d'),
            ])
            ->values();

        return Inertia::render('Contracts/Index', [
            'contracts' => $paginator,
            'expiringAssets' => $expiringAssets,
            'filters' => ['search' => $search, 'status' => $status],
            'can' => [
                'manage' => $request->user()->can('manage', ServiceContract::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('manage', ServiceContract::class);

        return Inertia::render('Contracts/Form', [
            'contract' => null,
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($v) => ['value' => (string) $v->id, 'label' => $v->name])->values(),
            'assets' => Asset::query()->visibleTo($request->user())->with('unit')->whereNull('cancelled_at')->where('status', '!=', AssetStatus::DIHAPUSKAN->value)->orderBy('name')->get()->map(fn (Asset $a) => [
                'id' => $a->id,
                'inventory_code' => $a->inventory_code,
                'name' => $a->name,
                'unit_name' => $a->unit?->name,
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage', ServiceContract::class);

        $validated = $request->validate([
            'number' => ['required', 'string', 'max:64', 'unique:service_contracts,number'],
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'scope' => ['required', 'string', 'min:5', 'max:2000'],
            'value' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'asset_ids' => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['integer', Rule::exists('assets', 'id')->whereIn('id', $this->visibleAssetIds($request))],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [], [
            'number' => 'Nomor kontrak',
            'vendor_id' => 'Vendor',
            'starts_on' => 'Tanggal mulai',
            'ends_on' => 'Tanggal berakhir',
            'scope' => 'Cakupan kontrak',
            'value' => 'Nilai kontrak',
            'asset_ids' => 'Daftar aset',
        ]);

        $contract = DB::transaction(function () use ($validated, $request): ServiceContract {
            $contract = ServiceContract::query()->create([
                'number' => trim((string) $validated['number']),
                'vendor_id' => (int) $validated['vendor_id'],
                'starts_on' => $validated['starts_on'],
                'ends_on' => $validated['ends_on'],
                'scope' => trim((string) $validated['scope']),
                'value' => $validated['value'],
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                'is_active' => true,
            ]);

            $contract->assets()->sync($validated['asset_ids']);

            if ($request->hasFile('document')) {
                $file = $request->file('document');
                $path = $file->store("attachments/contracts/{$contract->id}", 'local');
                Attachment::query()->create([
                    'attachable_type' => $contract->getMorphClass(),
                    'attachable_id' => $contract->id,
                    'category' => AttachmentCategory::LAINNYA,
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getClientMimeType() ?: 'application/octet-stream',
                    'size' => $file->getSize() ?: 0,
                    'uploaded_by' => $request->user()->id,
                ]);
            }

            return $contract;
        });

        return redirect()
            ->route('contracts.show', $contract->id)
            ->with('success', "Kontrak servis {$contract->number} berhasil disimpan.");
    }

    public function show(Request $request, ServiceContract $contract): Response
    {
        Gate::authorize('view', $contract);

        $contract->load(['vendor', 'assets.unit', 'attachments']);

        return Inertia::render('Contracts/Show', [
            'contract' => [
                'id' => $contract->id,
                'number' => $contract->number,
                'vendor_name' => $contract->vendor?->name,
                'vendor_phone' => $contract->vendor?->phone,
                'vendor_contact' => $contract->vendor?->contact_person,
                'starts_on' => $contract->starts_on?->format('Y-m-d'),
                'ends_on' => $contract->ends_on?->format('Y-m-d'),
                'scope' => $contract->scope,
                'value' => (float) $contract->value,
                'notes' => $contract->notes,
                'is_active' => $contract->is_active,
                'assets' => $contract->assets->map(fn (Asset $a) => [
                    'id' => $a->id,
                    'inventory_code' => $a->inventory_code,
                    'name' => $a->name,
                    'unit_name' => $a->unit?->name,
                ])->values(),
                'attachments' => $contract->attachments->map(fn (Attachment $att) => [
                    'id' => $att->id,
                    'original_name' => $att->original_name,
                    'download_url' => route('contracts.attachments.download', [$contract->id, $att->id]),
                ])->values(),
            ],
            'can' => [
                'manage' => $request->user()->can('manage', ServiceContract::class),
            ],
        ]);
    }

    public function edit(Request $request, ServiceContract $contract): Response
    {
        Gate::authorize('manage', ServiceContract::class);

        $contract->load('assets');

        return Inertia::render('Contracts/Form', [
            'contract' => [
                'id' => $contract->id,
                'number' => $contract->number,
                'vendor_id' => (string) $contract->vendor_id,
                'starts_on' => $contract->starts_on?->format('Y-m-d'),
                'ends_on' => $contract->ends_on?->format('Y-m-d'),
                'scope' => $contract->scope,
                'value' => (float) $contract->value,
                'notes' => $contract->notes ?? '',
                'is_active' => $contract->is_active,
                'asset_ids' => $contract->assets->pluck('id')->all(),
            ],
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($v) => ['value' => (string) $v->id, 'label' => $v->name])->values(),
            'assets' => Asset::query()->visibleTo($request->user())->with('unit')->whereNull('cancelled_at')->where('status', '!=', AssetStatus::DIHAPUSKAN->value)->orderBy('name')->get()->map(fn (Asset $a) => [
                'id' => $a->id,
                'inventory_code' => $a->inventory_code,
                'name' => $a->name,
                'unit_name' => $a->unit?->name,
            ])->values(),
        ]);
    }

    public function update(Request $request, ServiceContract $contract): RedirectResponse
    {
        Gate::authorize('manage', ServiceContract::class);

        $validated = $request->validate([
            'number' => ['required', 'string', 'max:64', Rule::unique('service_contracts', 'number')->ignore($contract->id)],
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'scope' => ['required', 'string', 'min:5', 'max:2000'],
            'value' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'asset_ids' => ['required', 'array', 'min:1'],
            'asset_ids.*' => ['integer', Rule::exists('assets', 'id')->whereIn('id', $this->visibleAssetIds($request))],
        ]);

        $hiddenAttachedIds = $contract->assets()
            ->whereNotIn('assets.id', $this->visibleAssetIds($request))
            ->pluck('assets.id')
            ->all();

        DB::transaction(function () use ($contract, $validated): void {
            $contract->update([
                'number' => trim((string) $validated['number']),
                'vendor_id' => (int) $validated['vendor_id'],
                'starts_on' => $validated['starts_on'],
                'ends_on' => $validated['ends_on'],
                'scope' => trim((string) $validated['scope']),
                'value' => $validated['value'],
                'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                'is_active' => (bool) $validated['is_active'],
            ]);

            $contract->assets()->sync(array_merge($validated['asset_ids'], $hiddenAttachedIds));
        });

        return redirect()
            ->route('contracts.show', $contract->id)
            ->with('success', 'Kontrak servis berhasil diperbarui.');
    }

    /**
     * @return list<int>
     */
    private function visibleAssetIds(Request $request): array
    {
        return Asset::query()->visibleTo($request->user())->pluck('id')->all();
    }

    public function downloadAttachment(ServiceContract $contract, Attachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $contract);

        if ($attachment->attachable_type !== $contract->getMorphClass() || (int) $attachment->attachable_id !== (int) $contract->id) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($attachment->path)) {
            abort(404);
        }

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
