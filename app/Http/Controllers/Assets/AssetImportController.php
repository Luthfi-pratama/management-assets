<?php

namespace App\Http\Controllers\Assets;

use App\Enums\AssetImportStatus;
use App\Exports\AssetImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assets\ImportPreviewRequest;
use App\Models\Asset;
use App\Models\AssetImport;
use App\Services\AssetImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssetImportController extends Controller
{
    public function __construct(
        private readonly AssetImportService $importService,
    ) {}

    public function index(): Response
    {
        Gate::authorize('import', Asset::class);

        $imports = AssetImport::query()
            ->with('uploader:id,name')
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn (AssetImport $import): array => [
                'id' => $import->id,
                'original_name' => $import->original_name,
                'uploader_name' => $import->uploader?->name,
                'total_rows' => $import->total_rows,
                'success_rows' => $import->success_rows,
                'failed_rows' => $import->failed_rows,
                'status' => $import->status->value,
                'status_label' => $import->status->label(),
                'created_at' => $import->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('Assets/Import', [
            'history' => $imports,
            'preview' => null,
        ]);
    }

    public function template(): BinaryFileResponse
    {
        Gate::authorize('import', Asset::class);

        return Excel::download(new AssetImportTemplateExport, 'template-impor-aset.xlsx');
    }

    public function preview(ImportPreviewRequest $request): Response
    {
        $result = $this->importService->preview($request->file('file'), $request->user());

        $imports = AssetImport::query()
            ->with('uploader:id,name')
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(fn (AssetImport $import): array => [
                'id' => $import->id,
                'original_name' => $import->original_name,
                'uploader_name' => $import->uploader?->name,
                'total_rows' => $import->total_rows,
                'success_rows' => $import->success_rows,
                'failed_rows' => $import->failed_rows,
                'status' => $import->status->value,
                'status_label' => $import->status->label(),
                'created_at' => $import->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('Assets/Import', [
            'history' => $imports,
            'preview' => [
                'import_id' => $result['import']->id,
                'original_name' => $result['import']->original_name,
                'total_rows' => $result['import']->total_rows,
                'success_rows' => $result['import']->success_rows,
                'failed_rows' => $result['import']->failed_rows,
                'valid_preview' => $result['valid_preview'],
                'errors' => $result['errors'],
            ],
        ]);
    }

    public function confirm(AssetImport $assetImport): RedirectResponse
    {
        Gate::authorize('import', Asset::class);

        if ($assetImport->status !== AssetImportStatus::PREVIEW) {
            return redirect()
                ->route('assets.import.index')
                ->with('error', 'Sesi impor ini sudah pernah diproses.');
        }

        $completed = $this->importService->confirm($assetImport, request()->user());

        return redirect()
            ->route('assets.import.index')
            ->with('success', "Impor selesai: {$completed->success_rows} aset berhasil disimpan sebagai Draf ({$completed->failed_rows} baris dilewati).");
    }
}
