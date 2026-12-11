<?php

use App\Enums\Urgency;
use App\Services\SlaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('kritis sla is calculated 24/7 regardless of work hours and weekends', function () {
    $sla = app(SlaService::class);

    // Saturday 22:00 WIB
    $saturdayNight = Carbon::create(2026, 12, 12, 22, 0, 0, 'Asia/Jakarta');
    $deadlines = $sla->calculateDeadlines(Urgency::KRITIS, $saturdayNight);

    expect($deadlines['response_due_at']->format('Y-m-d H:i'))->toBe('2026-12-12 22:30');
    expect($deadlines['resolution_due_at']->format('Y-m-d H:i'))->toBe('2026-12-13 22:00');
});

test('non-kritis sla skips non-working hours and weekends', function () {
    $sla = app(SlaService::class);

    // Friday 15:00 WIB (1 hour left before 16:00). TINGGI response_min = 120 min.
    // 60 min on Friday (15:00-16:00) + 60 min on Monday (07:30-08:30) => Monday 08:30
    $fridayAfternoon = Carbon::create(2026, 12, 11, 15, 0, 0, 'Asia/Jakarta');
    $deadlines = $sla->calculateDeadlines(Urgency::TINGGI, $fridayAfternoon);

    expect($deadlines['response_due_at']->format('Y-m-d H:i'))->toBe('2026-12-14 08:30');
});
