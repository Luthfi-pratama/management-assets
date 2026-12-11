<?php

namespace App\Services;

use App\Enums\ApprovalDecision;
use App\Enums\AssetStatus;
use App\Enums\MaintenanceType;
use App\Enums\TicketStatus;
use App\Exceptions\SelfApprovalNotAllowed;
use App\Models\Approval;
use App\Models\Asset;
use App\Models\AssetStatusHistory;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public function __construct(
        private readonly DepreciationCalculator $depreciationCalculator,
        private readonly ApprovalService $approvalService,
    ) {}

    /**
     * @param  array{period?: string, unit_id?: int|null}  $filters
     * @return array<string, mixed>
     */
    public function forUser(User $user, array $filters = []): array
    {
        $period = (string) ($filters['period'] ?? 'month');
        $unitId = ! empty($filters['unit_id']) ? (int) $filters['unit_id'] : null;

        $cacheKey = sprintf('dashboard:v1:%d:%s:%s', $user->id, $period, $unitId ?? 'all');

        return Cache::remember($cacheKey, 300, fn () => $this->compute($user, $period, $unitId));
    }

    /**
     * @return array<string, mixed>
     */
    private function compute(User $user, string $period, ?int $unitId): array
    {
        $now = now('Asia/Jakarta');
        $today = $now->copy()->startOfDay();
        [$periodStart, $prevStart, $prevEnd] = $this->resolvePeriodBounds($period, $now);

        $isStafOnly = $user->hasRole('STAF_UNIT') && ! $user->hasAnyRole([
            'SUPER_ADMIN', 'ADMIN_ASET', 'PENANGGUNG_JAWAB_UNIT', 'MANAJEMEN', 'PEJABAT_PERSETUJUAN', 'AUDITOR',
        ]);
        $canViewValue = ! $isStafOnly;
        $isTechnician = $user->hasRole('TEKNISI_PEMELIHARAAN') && $user->technician_field !== null;

        $assetsQuery = Asset::query()
            ->visibleTo($user)
            ->with(['subcategory.category', 'maintenanceSchedules'])
            ->whereNull('cancelled_at')
            ->where('status', '!=', AssetStatus::DIHAPUSKAN->value);

        if ($unitId !== null && $user->can('asset.view_all')) {
            $assetsQuery->where('unit_id', $unitId);
        }

        $assets = $assetsQuery->get();
        $totalAssets = $assets->count();

        $newAssetsCount = $periodStart
            ? $assets->filter(fn (Asset $a) => $a->created_at && $a->created_at->gte($periodStart))->count()
            : $totalAssets;

        $prevNewAssetsCount = ($prevStart && $prevEnd)
            ? $assets->filter(fn (Asset $a) => $a->created_at && $a->created_at->between($prevStart, $prevEnd))->count()
            : 0;

        $totalAcqValue = null;
        $totalBookValue = null;
        if ($canViewValue) {
            $totalAcqValue = (float) $assets->sum('acquisition_value');
            $totalBookValue = (float) $assets->sum(fn (Asset $a) => $this->depreciationCalculator->bookValueAt($a, $now)['book_value']);
        }

        // Medical Readiness Index
        $medAssets = $assets->filter(fn (Asset $a) => $a->subcategory?->category?->code === 'MEDIS');
        $medTotal = $medAssets->count();
        $medReady = $medAssets->filter(function (Asset $a) use ($today): bool {
            if ($a->status !== AssetStatus::SIAP_PAKAI) {
                return false;
            }
            if (! $a->requires_calibration) {
                return true;
            }
            $cal = $a->maintenanceSchedules->first(fn ($s) => $s->is_active && $s->type === MaintenanceType::KALIBRASI);

            return $cal === null || ($cal->next_due_on !== null && $cal->next_due_on->copy()->startOfDay()->gte($today));
        })->count();

        // Status distribution
        $statusDistribution = collect(AssetStatus::cases())
            ->filter(fn (AssetStatus $s) => $s !== AssetStatus::DIHAPUSKAN)
            ->map(fn (AssetStatus $s) => [
                'status' => $s->value,
                'label' => $s->label(),
                'count' => $assets->where('status', $s)->count(),
            ])
            ->values();

        // Tickets scope
        $assetIds = $assets->pluck('id')->all();
        $ticketsQuery = Ticket::query()->whereIn('asset_id', $assetIds === [] ? [-1] : $assetIds);
        if ($isTechnician) {
            $ticketsQuery->where('technician_field', $user->technician_field->value);
        }

        $allTickets = (clone $ticketsQuery)->with('asset.subcategory.category')->get();
        $activeTicketsCount = $allTickets
            ->whereNotIn('status', [TicketStatus::SELESAI, TicketStatus::DITUTUP, TicketStatus::DIBATALKAN])
            ->count();
        $breachedTicketsCount = $allTickets
            ->whereNotIn('status', [TicketStatus::SELESAI, TicketStatus::DITUTUP, TicketStatus::DIBATALKAN])
            ->where('is_sla_breached', true)
            ->count();

        // Period tickets for MTTR & response time
        $periodTickets = $periodStart
            ? $allTickets->filter(fn (Ticket $t) => $t->created_at && $t->created_at->gte($periodStart))
            : $allTickets;

        $completedTickets = $periodTickets->filter(fn (Ticket $t) => $t->completed_at !== null && $t->created_at !== null);
        $mttrHours = $completedTickets->isNotEmpty()
            ? round($completedTickets->avg(fn (Ticket $t) => $t->created_at->diffInMinutes($t->completed_at) / 60), 1)
            : 0.0;

        $respondedTickets = $periodTickets->filter(fn (Ticket $t) => $t->responded_at !== null && $t->created_at !== null);
        $avgResponseMinutes = $respondedTickets->isNotEmpty()
            ? round($respondedTickets->avg(fn (Ticket $t) => $t->created_at->diffInMinutes($t->responded_at)), 0)
            : 0.0;

        // Maintenance schedules & records
        $schedules = MaintenanceSchedule::query()
            ->whereIn('asset_id', $assetIds === [] ? [-1] : $assetIds)
            ->where('is_active', true)
            ->get();

        $upcomingMaintenanceCount = $schedules
            ->filter(fn ($s) => $s->next_due_on && $s->next_due_on->copy()->startOfDay()->lte($today->copy()->addDays(30)))
            ->count();

        $overdueCalibrationsCount = $schedules
            ->filter(fn ($s) => $s->type === MaintenanceType::KALIBRASI && $s->next_due_on && $s->next_due_on->copy()->startOfDay()->lt($today))
            ->count();

        $recordsQuery = MaintenanceRecord::query()
            ->with('schedule')
            ->whereIn('asset_id', $assetIds === [] ? [-1] : $assetIds);
        if ($periodStart) {
            $recordsQuery->whereDate('performed_on', '>=', $periodStart->toDateString());
        }
        $records = $recordsQuery->get();
        $pmCompliancePct = $records->isNotEmpty()
            ? round(($records->filter(fn ($r) => $r->schedule === null || $r->schedule->next_due_on === null || $r->performed_on->lte($r->schedule->next_due_on))->count() / $records->count()) * 100, 1)
            : 100.0;

        // Critical medical equipment uptime
        $criticalUptimePct = $this->calculateCriticalUptime($medAssets, $periodStart ?? $today->copy()->subDays(30), $now);

        // Warranties expiring <= 60 days
        $warningDays = (int) Settings::get('warranty.warning_days', 60);
        $expiringWarrantiesCount = $assets->filter(function (Asset $a) use ($today, $warningDays): bool {
            if ($a->warranty_ends_on === null) {
                return false;
            }
            $end = $a->warranty_ends_on->copy()->startOfDay();

            return $end->gte($today) && $today->diffInDays($end) <= $warningDays;
        })->count();

        // Pending approvals for user
        $pendingApprovalsCount = 0;
        if ($user->can('mutation.approve') || $user->can('disposal.approve')) {
            $pendingApprovalsCount = Approval::query()
                ->with('approvable')
                ->where('decision', ApprovalDecision::MENUNGGU->value)
                ->get()
                ->filter(function (Approval $step) use ($user): bool {
                    try {
                        return $this->approvalService->checkEligibility($step, $user)['allowed'];
                    } catch (SelfApprovalNotAllowed) {
                        return false;
                    }
                })
                ->count();
        }

        // Tickets per day (last 14 days)
        $ticketsPerDay = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = $today->copy()->subDays($i);
            $dayStr = $day->toDateString();
            $dayTickets = $allTickets->filter(fn (Ticket $t) => $t->created_at && $t->created_at->timezone('Asia/Jakarta')->toDateString() === $dayStr);

            $ticketsPerDay[] = [
                'date' => $day->format('d/m'),
                'medis' => $dayTickets->filter(fn (Ticket $t) => $t->asset?->subcategory?->category?->code === 'MEDIS')->count(),
                'non_medis' => $dayTickets->filter(fn (Ticket $t) => $t->asset?->subcategory?->category?->code !== 'MEDIS')->count(),
            ];
        }

        // Maintenance cost per month (last 12 months)
        $costMonthly = null;
        if ($canViewValue) {
            $costMonthly = [];
            for ($i = 11; $i >= 0; $i--) {
                $monthStart = $today->copy()->startOfMonth()->subMonths($i);
                $monthEnd = $monthStart->copy()->endOfMonth();

                $tCost = (float) $allTickets
                    ->filter(fn (Ticket $t) => $t->created_at && $t->created_at->between($monthStart, $monthEnd))
                    ->sum('cost');

                $mCost = (float) MaintenanceRecord::query()
                    ->whereIn('asset_id', $assetIds === [] ? [-1] : $assetIds)
                    ->whereBetween('performed_on', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->sum('cost');

                $costMonthly[] = [
                    'month' => $monthStart->translatedFormat('M y'),
                    'cost' => $tCost + $mCost,
                ];
            }
        }

        // Top 10 most broken assets
        $topBroken = $allTickets
            ->groupBy('asset_id')
            ->map(function ($group) use ($canViewValue) {
                $first = $group->first();

                return [
                    'asset_id' => $first->asset_id,
                    'inventory_code' => $first->asset?->inventory_code,
                    'name' => $first->asset?->name,
                    'tickets_count' => $group->count(),
                    'total_cost' => $canViewValue ? (float) $group->sum('cost') : null,
                ];
            })
            ->sortByDesc('tickets_count')
            ->take(10)
            ->values();

        $topCost = $canViewValue
            ? $topBroken->sortByDesc('total_cost')->take(10)->values()
            : collect();

        $newTrendPct = $prevNewAssetsCount > 0
            ? round((($newAssetsCount - $prevNewAssetsCount) / $prevNewAssetsCount) * 100, 1)
            : ($newAssetsCount > 0 ? 100.0 : 0.0);

        return [
            'period' => $period,
            'can_view_value' => $canViewValue,
            'summary' => [
                'total_assets' => $totalAssets,
                'new_assets_in_period' => $newAssetsCount,
                'new_assets_trend_pct' => $newTrendPct,
                'total_acquisition_value' => $totalAcqValue,
                'total_book_value' => $totalBookValue,
                'active_tickets_count' => $activeTicketsCount,
                'upcoming_maintenance_count' => $upcomingMaintenanceCount,
            ],
            'readiness' => [
                'numerator' => $medReady,
                'denominator' => $medTotal,
                'percentage' => $medTotal > 0 ? round(($medReady / $medTotal) * 100, 1) : 100.0,
            ],
            'action_counts' => [
                'overdue_calibrations' => $overdueCalibrationsCount,
                'breached_tickets' => $breachedTicketsCount,
                'expiring_warranties' => $expiringWarrantiesCount,
                'pending_approvals' => $pendingApprovalsCount,
            ],
            'kpis' => [
                'mttr_hours' => $mttrHours,
                'avg_response_minutes' => $avgResponseMinutes,
                'pm_compliance_pct' => $pmCompliancePct,
                'critical_uptime_pct' => $criticalUptimePct,
            ],
            'status_distribution' => $statusDistribution,
            'tickets_per_day' => $ticketsPerDay,
            'maintenance_cost_monthly' => $costMonthly,
            'top_broken_assets' => $topBroken,
            'top_cost_assets' => $topCost,
        ];
    }

    /**
     * @return array{0: Carbon|null, 1: Carbon|null, 2: Carbon|null}
     */
    private function resolvePeriodBounds(string $period, Carbon $now): array
    {
        return match ($period) {
            'month' => [
                $now->copy()->startOfMonth(),
                $now->copy()->subMonthNoOverflow()->startOfMonth(),
                $now->copy()->subMonthNoOverflow()->endOfMonth(),
            ],
            'quarter' => [
                $now->copy()->startOfQuarter(),
                $now->copy()->subQuarterNoOverflow()->startOfQuarter(),
                $now->copy()->subQuarterNoOverflow()->endOfQuarter(),
            ],
            'year' => [
                $now->copy()->startOfYear(),
                $now->copy()->subYearNoOverflow()->startOfYear(),
                $now->copy()->subYearNoOverflow()->endOfYear(),
            ],
            default => [null, null, null],
        };
    }

    private function calculateCriticalUptime($medAssets, Carbon $start, Carbon $end): float
    {
        $criticalAssets = $medAssets->filter(fn (Asset $a) => in_array(strtoupper((string) $a->risk_class), ['HIGH', 'TINGGI', 'CRITICAL', 'KRITIS', 'C'], true));
        if ($criticalAssets->isEmpty()) {
            $criticalAssets = $medAssets;
        }
        if ($criticalAssets->isEmpty()) {
            return 100.0;
        }

        $totalMinutes = max(1, (int) $start->diffInMinutes($end));
        $assetIds = $criticalAssets->pluck('id')->all();

        $histories = AssetStatusHistory::query()
            ->whereIn('asset_id', $assetIds)
            ->where('created_at', '>=', $start)
            ->where('created_at', '<=', $end)
            ->orderBy('created_at')
            ->get()
            ->groupBy('asset_id');

        $uptimeSum = 0.0;

        foreach ($criticalAssets as $asset) {
            $assetHistories = $histories->get($asset->id);
            if ($assetHistories === null || $assetHistories->isEmpty()) {
                $uptimeSum += $asset->status === AssetStatus::SIAP_PAKAI ? 100.0 : 0.0;

                continue;
            }

            $readyMinutes = 0;
            $cursor = $start->copy();
            $currentStatus = $assetHistories->first()->from_status ?? $asset->status;

            foreach ($assetHistories as $h) {
                $segMinutes = max(0, (int) $cursor->diffInMinutes($h->created_at));
                if ($currentStatus === AssetStatus::SIAP_PAKAI) {
                    $readyMinutes += $segMinutes;
                }
                $cursor = $h->created_at->copy();
                $currentStatus = $h->to_status;
            }

            $tailMinutes = max(0, (int) $cursor->diffInMinutes($end));
            if ($currentStatus === AssetStatus::SIAP_PAKAI) {
                $readyMinutes += $tailMinutes;
            }

            $uptimeSum += min(100.0, ($readyMinutes / $totalMinutes) * 100.0);
        }

        return round($uptimeSum / $criticalAssets->count(), 1);
    }
}
