<?php

namespace App\Services;

use App\Enums\Urgency;
use App\Support\Settings;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class SlaService
{
    /**
     * Calculate response and resolution deadlines for a ticket urgency.
     *
     * @return array{response_due_at: Carbon, resolution_due_at: Carbon}
     */
    public function calculateDeadlines(Urgency $urgency, ?CarbonInterface $from = null): array
    {
        $start = ($from ? Carbon::instance($from) : now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');

        $slaConfig = Settings::get('ticket.sla', []);
        $rule = $slaConfig[$urgency->value] ?? match ($urgency) {
            Urgency::KRITIS => ['response_min' => 30, 'resolve_hours' => 24],
            Urgency::TINGGI => ['response_min' => 120, 'resolve_hours' => 72],
            Urgency::SEDANG => ['response_min' => 480, 'resolve_hours' => 120],
            Urgency::RENDAH => ['response_min' => 1440, 'resolve_hours' => 240],
        };

        $responseMinutes = max(1, (int) ($rule['response_min'] ?? 480));
        $resolveMinutes = max(1, (int) ($rule['resolve_hours'] ?? 120) * 60);

        if ($urgency === Urgency::KRITIS) {
            return [
                'response_due_at' => $start->copy()->addMinutes($responseMinutes),
                'resolution_due_at' => $start->copy()->addMinutes($resolveMinutes),
            ];
        }

        $workHours = $this->workHoursConfig();

        return [
            'response_due_at' => $this->addWorkingMinutes($start, $responseMinutes, $workHours),
            'resolution_due_at' => $this->addWorkingMinutes($start, $resolveMinutes, $workHours),
        ];
    }

    /**
     * Add working minutes to a timestamp according to configured work hours and days.
     *
     * @param  array{start?: string, end?: string, days?: list<int>}|null  $workHours
     */
    public function addWorkingMinutes(CarbonInterface $from, int $minutes, ?array $workHours = null): Carbon
    {
        $config = $workHours ?? $this->workHoursConfig();
        $startStr = (string) ($config['start'] ?? '07:30');
        $endStr = (string) ($config['end'] ?? '16:00');
        $days = array_values(array_map('intval', $config['days'] ?? [1, 2, 3, 4, 5]));

        if ($days === []) {
            $days = [1, 2, 3, 4, 5];
        }

        $cursor = Carbon::instance($from)->copy()->timezone('Asia/Jakarta');
        $remaining = max(0, $minutes);

        if ($remaining === 0) {
            return $cursor;
        }

        $cursor = $this->snapToWorkStart($cursor, $startStr, $endStr, $days);

        // Guard against misconfigured zero-length workdays
        $dailyMinutes = $this->dailyWorkMinutes($startStr, $endStr);
        if ($dailyMinutes <= 0) {
            return $cursor->addMinutes($remaining);
        }

        while ($remaining > 0) {
            $dayEnd = $this->setTime($cursor, $endStr);
            $available = (int) $cursor->diffInMinutes($dayEnd, false);

            if ($available <= 0) {
                $cursor = $this->nextWorkdayStart($cursor, $startStr, $days);

                continue;
            }

            if ($remaining <= $available) {
                $cursor->addMinutes($remaining);
                $remaining = 0;
            } else {
                $remaining -= $available;
                $cursor = $this->nextWorkdayStart($cursor, $startStr, $days);
            }
        }

        return $cursor;
    }

    /**
     * Count full working days elapsed between two dates (used by auto-close).
     */
    public function countWorkdaysElapsed(CarbonInterface $from, CarbonInterface $to): int
    {
        $config = $this->workHoursConfig();
        $days = array_values(array_map('intval', $config['days'] ?? [1, 2, 3, 4, 5]));
        if ($days === []) {
            $days = [1, 2, 3, 4, 5];
        }

        $startDate = Carbon::instance($from)->copy()->timezone('Asia/Jakarta')->startOfDay();
        $endDate = Carbon::instance($to)->copy()->timezone('Asia/Jakarta')->startOfDay();

        if ($endDate->lte($startDate)) {
            return 0;
        }

        $count = 0;
        $cursor = $startDate->copy()->addDay();

        while ($cursor->lte($endDate)) {
            if (in_array($cursor->dayOfWeekIso, $days, true)) {
                $count++;
            }
            $cursor->addDay();
        }

        return $count;
    }

    /**
     * @return array{start: string, end: string, days: list<int>}
     */
    public function workHoursConfig(): array
    {
        $raw = Settings::get('work_hours', []);

        return [
            'start' => (string) ($raw['start'] ?? '07:30'),
            'end' => (string) ($raw['end'] ?? '16:00'),
            'days' => array_values(array_map('intval', $raw['days'] ?? [1, 2, 3, 4, 5])),
        ];
    }

    /**
     * @param  list<int>  $days
     */
    private function snapToWorkStart(Carbon $cursor, string $startStr, string $endStr, array $days): Carbon
    {
        if (! in_array($cursor->dayOfWeekIso, $days, true)) {
            return $this->nextWorkdayStart($cursor, $startStr, $days);
        }

        $dayStart = $this->setTime($cursor, $startStr);
        $dayEnd = $this->setTime($cursor, $endStr);

        if ($cursor->lt($dayStart)) {
            return $dayStart;
        }

        if ($cursor->gte($dayEnd)) {
            return $this->nextWorkdayStart($cursor, $startStr, $days);
        }

        return $cursor;
    }

    /**
     * @param  list<int>  $days
     */
    private function nextWorkdayStart(Carbon $cursor, string $startStr, array $days): Carbon
    {
        $next = $cursor->copy()->addDay();

        for ($i = 0; $i < 14; $i++) {
            if (in_array($next->dayOfWeekIso, $days, true)) {
                return $this->setTime($next, $startStr);
            }
            $next->addDay();
        }

        return $this->setTime($next, $startStr);
    }

    private function setTime(Carbon $date, string $timeStr): Carbon
    {
        [$hour, $minute] = array_pad(explode(':', $timeStr), 2, '0');

        return $date->copy()->setTime((int) $hour, (int) $minute, 0);
    }

    private function dailyWorkMinutes(string $startStr, string $endStr): int
    {
        $base = Carbon::today('Asia/Jakarta');
        $start = $this->setTime($base, $startStr);
        $end = $this->setTime($base, $endStr);

        return max(0, (int) $start->diffInMinutes($end, false));
    }
}
