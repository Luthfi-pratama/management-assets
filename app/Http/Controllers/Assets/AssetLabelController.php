<?php

namespace App\Http\Controllers\Assets;

use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\PrintLabelsRequest;
use App\Models\Asset;
use App\Models\LabelPrint;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AssetLabelController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('printLabel', Asset::class);

        $rawIds = $request->query('ids', []);
        if (is_string($rawIds)) {
            $rawIds = explode(',', $rawIds);
        }

        $ids = collect((array) $rawIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $format = in_array($request->query('format'), ['50x25', 'a4'], true)
            ? (string) $request->query('format')
            : '50x25';

        $appUrl = rtrim((string) config('app.url'), '/');

        $assets = $ids === []
            ? collect()
            : Asset::query()
                ->visibleTo($request->user())
                ->with('unit:id,name,code')
                ->withCount('labelPrints')
                ->whereIn('id', $ids)
                ->orderBy('inventory_code')
                ->get()
                ->map(function (Asset $asset) use ($appUrl): array {
                    $qrUrl = $appUrl.'/a/'.rawurlencode($asset->inventory_code);

                    return [
                        'id' => $asset->id,
                        'inventory_code' => $asset->inventory_code,
                        'name' => $asset->name,
                        'unit_name' => $asset->unit?->name ?? '-',
                        'unit_code' => $asset->unit?->code ?? '-',
                        'qr_url' => $qrUrl,
                        'qr_svg' => (string) QrCode::format('svg')->size(120)->margin(0)->generate($qrUrl),
                        'print_count' => $asset->label_prints_count,
                        'is_reprint' => $asset->label_prints_count > 0,
                    ];
                });

        return Inertia::render('Assets/Labels', [
            'assets' => $assets->values()->all(),
            'format' => $format,
            'organizationName' => (string) Settings::get('organization.name'),
            'hasReprints' => $assets->contains('is_reprint', true),
        ]);
    }

    public function store(PrintLabelsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $reason = isset($validated['reason']) ? trim((string) $validated['reason']) : null;

        $assets = Asset::query()
            ->visibleTo($user)
            ->withCount('labelPrints')
            ->whereIn('id', $validated['asset_ids'])
            ->get();

        DB::transaction(function () use ($assets, $user, $reason): void {
            foreach ($assets as $asset) {
                $isReprint = $asset->label_prints_count > 0;

                LabelPrint::query()->create([
                    'asset_id' => $asset->id,
                    'printed_by' => $user->id,
                    'is_reprint' => $isReprint,
                    'reason' => $isReprint ? $reason : null,
                ]);

                if ($isReprint) {
                    activity('asset')
                        ->performedOn($asset)
                        ->causedBy($user)
                        ->withProperties(['reason' => $reason])
                        ->log('Cetak ulang label QR aset');
                }
            }
        });

        return back()->with('success', "Riwayat cetak {$assets->count()} label QR berhasil dicatat.");
    }
}
