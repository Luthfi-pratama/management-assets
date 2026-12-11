<?php

namespace App\Http\Controllers\Maintenance;

use App\Enums\AssetStatus;
use App\Enums\MaintenanceResult;
use App\Enums\MaintenanceType;
use App\Enums\PlannedExecutor;
use App\Enums\TechnicianField;
use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\BulkStoreScheduleRequest;
use App\Http\Requests\Maintenance\StoreRecordRequest;
use App\Http\Requests\Maintenance\StoreScheduleRequest;
use App\Http\Requests\Maintenance\UpdateScheduleRequest;
use App\Models\Asset;
use App\Models\AssetSubcategory;
use App\Models\Attachment;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\PmChecklistTemplate;
use App\Models\Unit;
use App\Models\Vendor;
use App\Services\MaintenanceService;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaintenanceController extends Controller
{
    public function __construct(
        private readonly MaintenanceService $maintenanceService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', MaintenanceSchedule::class);

        $user = $request->user();
        $tab = (string) $request->string('tab', 'due');
        $search = trim((string) $request->string('search', ''));
        $type = (string) $request->string('type', '');
        $unitId = $request->integer('unit_id');
        $field = (string) $request->string('field', '');
        $today = now('Asia/Jakarta')->startOfDay();

        $schedulesQuery = MaintenanceSchedule::query()
            ->visibleTo($user)
            ->with(['asset.unit', 'asset.room', 'asset.subcategory', 'vendor', 'checklistTemplate']);

        if ($type !== '') {
            $schedulesQuery->where('type', $type);
        }

        if ($unitId > 0) {
            $schedulesQuery->whereHas('asset', fn ($q) => $q->where('unit_id', $unitId));
        }

        if ($field !== '') {
            $schedulesQuery->whereHas('asset.subcategory', fn ($q) => $q->where('technician_field', $field));
        }

        if ($search !== '') {
            $schedulesQuery->whereHas('asset', function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('inventory_code', 'like', "%{$search}%");
            });
        }

        $dueItems = collect();
        $schedulesPaginator = null;
        $recordsPaginator = null;
        $templates = collect();

        if ($tab === 'due') {
            $dueItems = (clone $schedulesQuery)
                ->where('is_active', true)
                ->whereDate('next_due_on', '<=', $today->copy()->addDays(30)->toDateString())
                ->orderBy('next_due_on')
                ->get()
                ->map(fn (MaintenanceSchedule $s) => $this->transformSchedule($s, $today))
                ->values();
        } elseif ($tab === 'schedules') {
            $schedulesPaginator = (clone $schedulesQuery)
                ->orderBy('next_due_on')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (MaintenanceSchedule $s) => $this->transformSchedule($s, $today));
        } elseif ($tab === 'records') {
            $recordsQuery = MaintenanceRecord::query()
                ->visibleTo($user)
                ->with(['asset.unit', 'asset.subcategory', 'performer', 'vendor', 'attachments', 'generatedTicket']);

            if ($type !== '') {
                $recordsQuery->where('type', $type);
            }
            if ($unitId > 0) {
                $recordsQuery->whereHas('asset', fn ($q) => $q->where('unit_id', $unitId));
            }
            if ($field !== '') {
                $recordsQuery->whereHas('asset.subcategory', fn ($q) => $q->where('technician_field', $field));
            }
            if ($search !== '') {
                $recordsQuery->where(function ($q) use ($search): void {
                    $q->where('certificate_number', 'like', "%{$search}%")
                        ->orWhere('executor_name', 'like', "%{$search}%")
                        ->orWhereHas('asset', fn ($aq) => $aq->where('name', 'like', "%{$search}%")->orWhere('inventory_code', 'like', "%{$search}%"));
                });
            }

            $recordsPaginator = $recordsQuery
                ->latest('performed_on')
                ->latest('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (MaintenanceRecord $r) => $this->transformRecord($r));
        } elseif ($tab === 'templates') {
            $templates = PmChecklistTemplate::query()
                ->with('subcategory')
                ->orderBy('name')
                ->get()
                ->map(fn (PmChecklistTemplate $t) => [
                    'id' => $t->id,
                    'subcategory_id' => $t->subcategory_id,
                    'subcategory_name' => $t->subcategory?->name,
                    'name' => $t->name,
                    'items' => $t->items ?? [],
                    'is_active' => $t->is_active,
                ])
                ->values();
        }

        return Inertia::render('Maintenance/Index', [
            'tab' => $tab,
            'dueItems' => $dueItems,
            'schedules' => $schedulesPaginator,
            'records' => $recordsPaginator,
            'templates' => $templates,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
                'type' => $type,
                'unit_id' => $unitId > 0 ? (string) $unitId : '',
                'field' => $field,
            ],
            'options' => [
                'types' => collect(MaintenanceType::cases())->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()])->values(),
                'fields' => collect(TechnicianField::cases())->map(fn ($f) => ['value' => $f->value, 'label' => $f->label()])->values(),
                'units' => Unit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['value' => (string) $u->id, 'label' => $u->name])->values(),
                'subcategories' => AssetSubcategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($s) => ['value' => (string) $s->id, 'label' => $s->name])->values(),
            ],
            'can' => [
                'schedule' => $user->can('schedule', MaintenanceSchedule::class),
                'record' => $user->can('record', MaintenanceRecord::class),
                'manage_templates' => $user->can('manageTemplates', MaintenanceSchedule::class),
            ],
        ]);
    }

    public function createSchedule(Request $request): Response
    {
        Gate::authorize('schedule', MaintenanceSchedule::class);

        $assets = Asset::query()
            ->with(['unit', 'subcategory'])
            ->whereNull('cancelled_at')
            ->where('status', '!=', AssetStatus::DIHAPUSKAN->value)
            ->orderBy('name')
            ->get()
            ->map(fn (Asset $a) => [
                'id' => $a->id,
                'inventory_code' => $a->inventory_code,
                'name' => $a->name,
                'unit_id' => $a->unit_id,
                'unit_name' => $a->unit?->name,
                'subcategory_id' => $a->subcategory_id,
                'subcategory_name' => $a->subcategory?->name,
                'pm_interval_months' => $a->subcategory?->pm_interval_months,
                'calibration_interval_months' => $a->subcategory?->calibration_interval_months,
            ])
            ->values();

        return Inertia::render('Maintenance/ScheduleForm', [
            'assets' => $assets,
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($v) => ['value' => (string) $v->id, 'label' => $v->name])->values(),
            'templates' => PmChecklistTemplate::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'subcategory_id'])->map(fn ($t) => ['value' => (string) $t->id, 'label' => $t->name, 'subcategory_id' => $t->subcategory_id])->values(),
            'subcategories' => AssetSubcategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($s) => ['value' => (string) $s->id, 'label' => $s->name])->values(),
            'units' => Unit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['value' => (string) $u->id, 'label' => $u->name])->values(),
            'options' => [
                'types' => collect(MaintenanceType::cases())->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()])->values(),
                'executors' => collect(PlannedExecutor::cases())->map(fn ($e) => ['value' => $e->value, 'label' => $e->label()])->values(),
            ],
            'preselectedAssetId' => $request->integer('asset_id') ?: null,
        ]);
    }

    public function storeSchedule(StoreScheduleRequest $request): RedirectResponse
    {
        Gate::authorize('schedule', MaintenanceSchedule::class);

        $this->maintenanceService->createSchedule($request->validated());

        return redirect()
            ->route('maintenance.index', ['tab' => 'schedules'])
            ->with('success', 'Jadwal pemeliharaan berhasil dibuat.');
    }

    public function bulkStoreSchedule(BulkStoreScheduleRequest $request): RedirectResponse
    {
        Gate::authorize('schedule', MaintenanceSchedule::class);

        $count = $this->maintenanceService->bulkCreateSchedules(
            $request->validated('asset_ids'),
            $request->validated(),
        );

        return redirect()
            ->route('maintenance.index', ['tab' => 'schedules'])
            ->with('success', "{$count} jadwal pemeliharaan massal berhasil dibuat.");
    }

    public function updateSchedule(UpdateScheduleRequest $request, MaintenanceSchedule $schedule): RedirectResponse
    {
        Gate::authorize('schedule', MaintenanceSchedule::class);

        $this->maintenanceService->updateSchedule($schedule, $request->validated());

        return back()->with('success', 'Jadwal pemeliharaan diperbarui.');
    }

    public function createRecord(Request $request): Response
    {
        Gate::authorize('record', MaintenanceRecord::class);

        $scheduleId = $request->integer('schedule_id');
        $schedule = $scheduleId > 0
            ? MaintenanceSchedule::query()->with(['asset.subcategory', 'checklistTemplate', 'vendor'])->findOrFail($scheduleId)
            : null;

        $assetId = $schedule?->asset_id ?? $request->integer('asset_id');

        $assets = Asset::query()
            ->with(['unit', 'subcategory'])
            ->whereNull('cancelled_at')
            ->where('status', '!=', AssetStatus::DIHAPUSKAN->value)
            ->orderBy('name')
            ->get()
            ->map(fn (Asset $a) => [
                'id' => $a->id,
                'inventory_code' => $a->inventory_code,
                'name' => $a->name,
                'unit_name' => $a->unit?->name,
                'subcategory_id' => $a->subcategory_id,
                'pm_interval_months' => $a->subcategory?->pm_interval_months ?? 6,
                'calibration_interval_months' => $a->subcategory?->calibration_interval_months ?? 12,
            ])
            ->values();

        $templates = PmChecklistTemplate::query()
            ->where('is_active', true)
            ->get(['id', 'subcategory_id', 'name', 'items']);

        return Inertia::render('Maintenance/RecordForm', [
            'schedule' => $schedule ? [
                'id' => $schedule->id,
                'asset_id' => $schedule->asset_id,
                'type' => $schedule->type->value,
                'interval_months' => $schedule->interval_months,
                'planned_executor' => $schedule->planned_executor->value,
                'vendor_id' => $schedule->vendor_id,
                'checklist_template_id' => $schedule->checklist_template_id,
            ] : null,
            'preselectedAssetId' => $assetId ?: null,
            'assets' => $assets,
            'templates' => $templates,
            'vendors' => Vendor::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($v) => ['value' => (string) $v->id, 'label' => $v->name])->values(),
            'options' => [
                'types' => collect(MaintenanceType::cases())->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()])->values(),
                'executors' => collect(PlannedExecutor::cases())->map(fn ($e) => ['value' => $e->value, 'label' => $e->label()])->values(),
                'results' => collect(MaintenanceResult::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()])->values(),
            ],
        ]);
    }

    public function storeRecord(StoreRecordRequest $request): RedirectResponse
    {
        Gate::authorize('record', MaintenanceRecord::class);

        $record = $this->maintenanceService->recordExecution(
            $request->user(),
            $request->validated(),
            $request->file('certificate'),
        );

        $message = $record->generated_ticket_id
            ? 'Hasil dicatat dan tiket corrective otomatis telah dibuat karena hasil Tidak Lulus.'
            : 'Hasil pemeliharaan / kalibrasi berhasil dicatat.';

        return redirect()
            ->route('maintenance.index', ['tab' => 'records'])
            ->with('success', $message);
    }

    public function downloadCertificate(MaintenanceRecord $record, Attachment $attachment): StreamedResponse
    {
        Gate::authorize('viewRecord', $record);

        if ($attachment->attachable_type !== $record->getMorphClass() || (int) $attachment->attachable_id !== (int) $record->id) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($attachment->path)) {
            abort(404);
        }

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    /**
     * @return array<string, mixed>
     */
    private function transformSchedule(MaintenanceSchedule $schedule, CarbonInterface $today): array
    {
        $due = $schedule->next_due_on?->copy()->startOfDay();
        $daysDiff = $due ? (int) $today->diffInDays($due, false) : null;

        $urgencyBucket = 'normal';
        if ($daysDiff !== null) {
            if ($daysDiff < 0) {
                $urgencyBucket = 'overdue';
            } elseif ($daysDiff <= 7) {
                $urgencyBucket = 'soon';
            } elseif ($daysDiff <= 30) {
                $urgencyBucket = 'upcoming';
            }
        }

        return [
            'id' => $schedule->id,
            'asset_id' => $schedule->asset_id,
            'asset_code' => $schedule->asset?->inventory_code,
            'asset_name' => $schedule->asset?->name,
            'unit_name' => $schedule->asset?->unit?->name,
            'room_name' => $schedule->asset?->room?->name,
            'technician_field_label' => $schedule->asset?->subcategory?->technician_field?->label(),
            'type' => $schedule->type->value,
            'type_label' => $schedule->type->label(),
            'interval_months' => $schedule->interval_months,
            'next_due_on' => $schedule->next_due_on?->format('Y-m-d'),
            'days_remaining' => $daysDiff,
            'urgency_bucket' => $urgencyBucket,
            'planned_executor' => $schedule->planned_executor->value,
            'planned_executor_label' => $schedule->planned_executor->label(),
            'vendor_name' => $schedule->vendor?->name,
            'is_active' => $schedule->is_active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function transformRecord(MaintenanceRecord $record): array
    {
        $cert = $record->attachments->first();

        return [
            'id' => $record->id,
            'asset_id' => $record->asset_id,
            'asset_code' => $record->asset?->inventory_code,
            'asset_name' => $record->asset?->name,
            'unit_name' => $record->asset?->unit?->name,
            'type' => $record->type->value,
            'type_label' => $record->type->label(),
            'performed_on' => $record->performed_on?->format('Y-m-d'),
            'executor_type_label' => $record->executor_type->label(),
            'executor_name' => $record->executor_name,
            'result' => $record->result->value,
            'result_label' => $record->result->label(),
            'certificate_number' => $record->certificate_number,
            'certificate_valid_until' => $record->certificate_valid_until?->format('Y-m-d'),
            'next_due_on' => $record->next_due_on?->format('Y-m-d'),
            'cost' => (float) $record->cost,
            'performer_name' => $record->performer?->name,
            'generated_ticket_id' => $record->generated_ticket_id,
            'generated_ticket_number' => $record->generatedTicket?->number,
            'certificate_download_url' => $cert ? route('maintenance.certificates.download', [$record->id, $cert->id]) : null,
        ];
    }
}
