<?php

namespace App\Http\Controllers\Assets;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class QrScanController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Scan/Index');
    }

    public function resolve(string $code): RedirectResponse
    {
        $asset = Asset::query()
            ->where('inventory_code', trim($code))
            ->firstOrFail();

        Gate::authorize('view', $asset);

        return redirect()->route('assets.show', $asset);
    }
}
