<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\StoreChecklistTemplateRequest;
use App\Models\MaintenanceSchedule;
use App\Models\PmChecklistTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PmChecklistTemplateController extends Controller
{
    public function store(StoreChecklistTemplateRequest $request): RedirectResponse
    {
        Gate::authorize('manageTemplates', MaintenanceSchedule::class);

        PmChecklistTemplate::query()->create([
            'subcategory_id' => $request->integer('subcategory_id'),
            'name' => $request->validated('name'),
            'items' => $request->validated('items'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Template checklist PM berhasil ditambahkan.');
    }

    public function update(StoreChecklistTemplateRequest $request, PmChecklistTemplate $template): RedirectResponse
    {
        Gate::authorize('manageTemplates', MaintenanceSchedule::class);

        $template->update([
            'subcategory_id' => $request->integer('subcategory_id'),
            'name' => $request->validated('name'),
            'items' => $request->validated('items'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Template checklist PM berhasil diperbarui.');
    }

    public function toggle(PmChecklistTemplate $template): RedirectResponse
    {
        Gate::authorize('manageTemplates', MaintenanceSchedule::class);

        $template->forceFill(['is_active' => ! $template->is_active])->save();

        return back()->with('success', 'Status template checklist diperbarui.');
    }
}
