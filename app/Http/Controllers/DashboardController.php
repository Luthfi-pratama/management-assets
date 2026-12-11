<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $period = (string) $request->string('period', 'month');
        $unitId = $request->integer('unit_id') ?: null;

        $data = $this->dashboardService->forUser($user, [
            'period' => $period,
            'unit_id' => $unitId,
        ]);

        return Inertia::render('Dashboard/Index', [
            'dashboard' => $data,
            'units' => $user->can('asset.view_all')
                ? Unit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['value' => (string) $u->id, 'label' => $u->name])->values()
                : [],
            'selectedUnitId' => $unitId ? (string) $unitId : '',
        ]);
    }
}
