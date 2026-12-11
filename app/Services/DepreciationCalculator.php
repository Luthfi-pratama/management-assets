<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Models\Asset;
use App\Models\DisposalItem;
use App\Support\Settings;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Straight-line depreciation calculator (PRD FR-10.1).
 *
 * Convention:
 * - Starts on the month following `acquisition_date` (`NEXT_MONTH`, configurable via `depreciation.start`).
 * - Extracomptable assets (`is_extracomptable`) are not depreciated.
 * - Disposed assets (`DIHAPUSKAN`) stop depreciating on their SK date.
 * - Rounded to whole Rupiah; rounding remainder is absorbed by the final useful-life month.
 */
class DepreciationCalculator
{
    /**
     * @return array{accumulated: float, book_value: float, period_depreciation: float}
     */
    public function bookValueAt(Asset $asset, CarbonInterface $date): array
    {
        $acquisitionValue = (float) $asset->acquisition_value;
        $residualValue = (float) ($asset->residual_value ?? 0);
        $usefulLifeMonths = (int) ($asset->useful_life_months ?? 0);

        if (
            $asset->is_extracomptable
            || $usefulLifeMonths <= 0
            || $acquisitionValue <= $residualValue
            || $asset->acquisition_date === null
        ) {
            return [
                'accumulated' => 0.0,
                'book_value' => round($acquisitionValue),
                'period_depreciation' => 0.0,
            ];
        }

        $effectiveDate = Carbon::instance($date)->copy()->timezone('Asia/Jakarta')->startOfMonth();

        if ($asset->status === AssetStatus::DIHAPUSKAN) {
            $disposalDate = $this->resolveDisposalDate($asset);
            if ($disposalDate !== null && $disposalDate->startOfMonth()->lt($effectiveDate)) {
                $effectiveDate = $disposalDate->startOfMonth();
            }
        }

        $startOption = (string) Settings::get('depreciation.start', 'NEXT_MONTH');
        $startMonth = $asset->acquisition_date->copy()->timezone('Asia/Jakarta')->startOfMonth();
        if ($startOption === 'NEXT_MONTH') {
            $startMonth->addMonth();
        }

        if ($effectiveDate->lt($startMonth)) {
            return [
                'accumulated' => 0.0,
                'book_value' => round($acquisitionValue),
                'period_depreciation' => 0.0,
            ];
        }

        $elapsedMonths = (($effectiveDate->year - $startMonth->year) * 12)
            + ($effectiveDate->month - $startMonth->month)
            + 1;

        $elapsedMonths = max(0, min($usefulLifeMonths, $elapsedMonths));

        $period = (string) Settings::get('depreciation.period', 'MONTHLY');
        $periodSize = match ($period) {
            'SEMESTER' => 6,
            'YEARLY' => 12,
            default => 1,
        };

        $completedMonths = $elapsedMonths >= $usefulLifeMonths
            ? $usefulLifeMonths
            : intdiv($elapsedMonths, $periodSize) * $periodSize;

        $depreciableBase = $acquisitionValue - $residualValue;
        $monthlyDep = $depreciableBase / $usefulLifeMonths;
        $periodDep = round($monthlyDep * $periodSize);

        if ($completedMonths <= 0) {
            return [
                'accumulated' => 0.0,
                'book_value' => round($acquisitionValue),
                'period_depreciation' => $periodDep,
            ];
        }

        if ($completedMonths >= $usefulLifeMonths) {
            $accumulated = round($depreciableBase);
            $bookValue = round($residualValue);
        } else {
            $accumulated = round($monthlyDep * $completedMonths);
            $bookValue = max(round($residualValue), round($acquisitionValue - $accumulated));
        }

        return [
            'accumulated' => (float) $accumulated,
            'book_value' => (float) $bookValue,
            'period_depreciation' => (float) $periodDep,
        ];
    }

    private function resolveDisposalDate(Asset $asset): ?Carbon
    {
        $item = DisposalItem::query()
            ->with('disposal')
            ->where('asset_id', $asset->id)
            ->whereHas('disposal', fn ($q) => $q->whereNotNull('finalized_at'))
            ->latest('id')
            ->first();

        $skDate = $item?->disposal?->sk_date;

        return $skDate ? $skDate->copy()->timezone('Asia/Jakarta') : null;
    }
}
