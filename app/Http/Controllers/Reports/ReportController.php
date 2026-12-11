<?php

namespace App\Http\Controllers\Reports;

use App\Enums\AssetStatus;
use App\Exports\TabularReportExport;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateReportExportJob;
use App\Models\AssetCategory;
use App\Models\Unit;
use App\Services\ReportService;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        $available = collect(ReportService::definitions())
            ->filter(fn (array $def) => $user->can($def['permission']))
            ->values();

        if ($available->isEmpty()) {
            abort(403, 'Anda tidak memiliki izin mengakses modul laporan.');
        }

        return Inertia::render('Reports/Index', [
            'reports' => $available,
            'canExport' => $user->can('report.export'),
        ]);
    }

    public function show(Request $request, string $type): Response
    {
        $def = ReportService::definitions()[$type] ?? null;
        if ($def === null) {
            abort(404);
        }

        $user = $request->user();
        if (! $user->can($def['permission'])) {
            abort(403);
        }

        $filters = [
            'date_from' => (string) $request->string('date_from', ''),
            'date_to' => (string) $request->string('date_to', ''),
            'unit_id' => (string) $request->string('unit_id', ''),
            'category_id' => (string) $request->string('category_id', ''),
            'status' => (string) $request->string('status', ''),
        ];

        $data = $this->reportService->generate($type, $user, $filters);

        return Inertia::render('Reports/Show', [
            'report' => $def,
            'columns' => $data['columns'],
            'rows' => array_slice($data['rows'], 0, 200),
            'totalRows' => count($data['rows']),
            'filters' => $filters,
            'canExport' => $user->can('report.export'),
            'options' => [
                'units' => $user->can('asset.view_all')
                    ? Unit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['value' => (string) $u->id, 'label' => $u->name])->values()
                    : [],
                'categories' => AssetCategory::query()->orderBy('name')->get(['id', 'name'])->map(fn ($c) => ['value' => (string) $c->id, 'label' => $c->name])->values(),
                'statuses' => collect(AssetStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])->values(),
            ],
        ]);
    }

    public function export(Request $request, string $type): HttpResponse|BinaryFileResponse|RedirectResponse
    {
        $def = ReportService::definitions()[$type] ?? null;
        if ($def === null) {
            abort(404);
        }

        $user = $request->user();
        if (! $user->can($def['permission']) || ! $user->can('report.export')) {
            abort(403);
        }

        $format = strtolower((string) $request->string('format', 'xlsx'));
        if (! in_array($format, ['xlsx', 'csv', 'pdf'], true)) {
            abort(422, 'Format ekspor tidak didukung.');
        }

        $filters = [
            'date_from' => (string) $request->string('date_from', ''),
            'date_to' => (string) $request->string('date_to', ''),
            'unit_id' => (string) $request->string('unit_id', ''),
            'category_id' => (string) $request->string('category_id', ''),
            'status' => (string) $request->string('status', ''),
        ];

        $data = $this->reportService->generate($type, $user, $filters);

        activity('report')
            ->causedBy($user)
            ->withProperties([
                'report_type' => $type,
                'format' => $format,
                'filters' => array_filter($filters),
                'row_count' => count($data['rows']),
            ])
            ->log(sprintf('Mengekspor laporan %s (%s)', $def['title'], strtoupper($format)));

        if (count($data['rows']) > 2000 && $format !== 'pdf') {
            GenerateReportExportJob::dispatch($type, $user->id, $filters, $format);

            return back()->with('success', 'Ekspor berukuran besar sedang diproses di latar belakang. Anda akan mendapat notifikasi saat siap diunduh.');
        }

        $filename = sprintf('Laporan-%s-%s.%s', $type, now('Asia/Jakarta')->format('Ymd'), $format);

        if ($format === 'pdf') {
            $periodText = ($filters['date_from'] || $filters['date_to'])
                ? ($filters['date_from'] ?: '...').' s.d. '.($filters['date_to'] ?: '...')
                : 'Semua Periode';

            $pdf = Pdf::loadView('pdf.report', [
                'title' => $def['title'],
                'columns' => $data['columns'],
                'rows' => $data['rows'],
                'orgName' => (string) Settings::get('organization.name', 'RSUD'),
                'orgAddress' => (string) Settings::get('organization.address', ''),
                'periodText' => $periodText,
                'printedAt' => now('Asia/Jakarta')->format('d/m/Y H:i'),
                'printedBy' => $user->name,
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        return Excel::download(
            new TabularReportExport($data['columns'], $data['rows']),
            $filename,
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX,
        );
    }

    public function downloadQueued(Request $request, string $file): StreamedResponse
    {
        $user = $request->user();
        if (! $user->can('report.export')) {
            abort(403);
        }

        $path = 'exports/reports/'.basename($file);
        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->download($path);
    }
}
