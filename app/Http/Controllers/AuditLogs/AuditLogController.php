<?php

namespace App\Http\Controllers\AuditLogs;

use App\Exports\AuditLogExport;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        if (! $request->user()->can('audit.view')) {
            abort(403);
        }

        $filters = [
            'search' => trim((string) $request->string('search', '')),
            'user_id' => (string) $request->string('user_id', ''),
            'log_name' => (string) $request->string('log_name', ''),
            'event' => (string) $request->string('event', ''),
            'date_from' => (string) $request->string('date_from', ''),
            'date_to' => (string) $request->string('date_to', ''),
        ];

        $query = $this->buildQuery($filters);

        $paginator = $query
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Activity $a) => [
                'id' => $a->id,
                'log_name' => $a->log_name,
                'event' => $a->event,
                'description' => $a->description,
                'subject_type' => $a->subject_type ? class_basename($a->subject_type) : null,
                'subject_id' => $a->subject_id,
                'causer_name' => $a->causer?->name ?? 'Sistem',
                'ip' => $a->properties?->get('ip'),
                'old' => $a->properties?->get('old'),
                'attributes' => $a->properties?->get('attributes'),
                'properties' => $a->properties?->toArray() ?? [],
                'created_at' => $a->created_at?->toIso8601String(),
            ]);

        return Inertia::render('AuditLogs/Index', [
            'logs' => $paginator,
            'filters' => $filters,
            'options' => [
                'users' => User::query()->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['value' => (string) $u->id, 'label' => $u->name])->values(),
                'modules' => Activity::query()->distinct()->whereNotNull('log_name')->pluck('log_name')->sort()->values()->map(fn ($m) => ['value' => $m, 'label' => $m]),
            ],
            'canExport' => $request->user()->can('audit.export'),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        if (! $request->user()->can('audit.export')) {
            abort(403);
        }

        $format = strtolower((string) $request->string('format', 'xlsx'));
        $filters = [
            'search' => trim((string) $request->string('search', '')),
            'user_id' => (string) $request->string('user_id', ''),
            'log_name' => (string) $request->string('log_name', ''),
            'event' => (string) $request->string('event', ''),
            'date_from' => (string) $request->string('date_from', ''),
            'date_to' => (string) $request->string('date_to', ''),
        ];

        $activities = $this->buildQuery($filters)->latest('id')->limit(5000)->get();

        return Excel::download(
            new AuditLogExport($activities),
            sprintf('Audit-Log-%s.%s', now('Asia/Jakarta')->format('Ymd'), $format === 'csv' ? 'csv' : 'xlsx'),
            $format === 'csv' ? \Maatwebsite\Excel\Excel::CSV : \Maatwebsite\Excel\Excel::XLSX,
        );
    }

    /**
     * @param  array<string, string>  $filters
     */
    private function buildQuery(array $filters)
    {
        return Activity::query()
            ->with('causer')
            ->when($filters['search'] !== '', fn ($q) => $q->where('description', 'like', "%{$filters['search']}%"))
            ->when($filters['user_id'] !== '', fn ($q) => $q->where('causer_id', (int) $filters['user_id']))
            ->when($filters['log_name'] !== '', fn ($q) => $q->where('log_name', $filters['log_name']))
            ->when($filters['event'] !== '', fn ($q) => $q->where('event', $filters['event']))
            ->when($filters['date_from'] !== '', fn ($q) => $q->whereDate('created_at', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn ($q) => $q->whereDate('created_at', '<=', $filters['date_to']));
    }
}
