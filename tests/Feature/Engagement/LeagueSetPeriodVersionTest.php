<?php

declare(strict_types=1);

/*
 * `leagues:set-period-version` (docs/44 §5, T10): the rollback of the word points inside an OPEN week / month - the row of the period
 * goes back to v1 and its table reads `learner_daily_stats` again; the rows of the days and `learner_score_periods` are untouched; a
 * closed period is final; `--dry-run` writes nothing.
 */

use App\Console\Commands\LeagueSetPeriodVersion;
use App\Domain\Engagement\Enums\ScoreCategory;
use App\Domain\Engagement\Services\LeagueService;
use App\Domain\Engagement\Services\MonthlyRatingService;
use App\Models\AuditLog;
use App\Models\LeagueMonth;
use App\Models\LeagueWeek;
use App\Models\Learner;
use App\Models\LearnerDailyStats;
use App\Models\LearnerScoreDay;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Queue::fake();
    config()->set('leagues.timezone', 'Asia/Tashkent');
    config()->set('leagues.scoring.mode', 'live');
    config()->set('leagues.scoring.versions.2.starts_on', '2027-02-01');
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-02-03 12:00', 'Asia/Tashkent')->utc());
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('puts an open v2 week back on v1: the table reads the day statistics again, the days of the points stay', function (): void {
    $learner = Learner::factory()->create();
    $leagues = app(LeagueService::class);
    $member = $leagues->place($learner, CarbonImmutable::now(), ScoreCategory::Free);
    $week = $member?->week;
    expect($week?->rules_version)->toBe(2);
    LearnerScoreDay::factory()->on('2027-02-02')->create(['learner_id' => $learner->id, 'week_points' => 50, 'month_points' => 50]);
    LearnerDailyStats::factory()->create(['learner_id' => $learner->id, 'date' => '2027-02-02', 'reviews_count' => 10, 'correct_count' => 10, 'new_words_count' => 0]);
    $group = $member->group;

    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => '2027-02-01', 'version' => '1', '--dry-run' => true])->assertSuccessful();
    expect(LeagueWeek::query()->findOrFail($week->id)->rules_version)->toBe(2);

    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => '2027-02-01', 'version' => '1'])->assertSuccessful();

    expect(LeagueWeek::query()->findOrFail($week->id)->rules_version)->toBe(1)
        ->and(LearnerScoreDay::query()->where('learner_id', $learner->id)->sole()->week_points)->toBe(50)
        ->and(AuditLog::query()->where('action', LeagueSetPeriodVersion::ACTION)->sole()->meta)->toBe(['period' => 'week', 'starts_on' => '2027-02-01', 'from' => 2, 'to' => 1]);
    // v1: the points of the table are the formula over the day statistics (10 reviews), not the 50 of the v2 day.
    $standing = $leagues->standings($group->refresh(), CarbonImmutable::now())->first();
    expect($standing->points)->not->toBe(50)->and($standing->points)->toBeGreaterThan(0);
});

it('refuses a closed period, a missing one, the version it has already, a bad argument', function (): void {
    $week = LeagueWeek::factory()->closed()->create(['starts_on' => '2027-01-25', 'ends_on' => '2027-01-31', 'rules_version' => 2]);
    app(LeagueService::class)->currentWeek(CarbonImmutable::now()); // the open week of 2027-02-01: v2

    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => '2027-01-25', 'version' => '1'])->assertFailed();
    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => '2027-03-01', 'version' => '1'])->assertFailed();
    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => '2027-02-01', 'version' => '2'])->assertFailed();
    $this->artisan('leagues:set-period-version', ['period' => 'day', 'starts_on' => '2027-02-01', 'version' => '1'])->assertFailed();
    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => '2027-02-01', 'version' => '3'])->assertFailed();
    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => 'tomorrow', 'version' => '1'])->assertFailed();

    expect(LeagueWeek::query()->findOrFail($week->id)->rules_version)->toBe(2)
        ->and(AuditLog::query()->where('action', LeagueSetPeriodVersion::ACTION)->count())->toBe(0);
});

it('sets an open month back to v1, and does not touch a month that is not open', function (): void {
    $months = app(MonthlyRatingService::class);
    $month = $months->currentMonth(CarbonImmutable::now());
    expect($month->rules_version)->toBe(2);

    $this->artisan('leagues:set-period-version', ['period' => 'month', 'starts_on' => '2027-02-01', 'version' => '1'])->assertSuccessful();
    expect(LeagueMonth::query()->findOrFail($month->id)->rules_version)->toBe(1);

    LeagueMonth::query()->whereKey($month->id)->update(['status' => 'pending_review']);
    $this->artisan('leagues:set-period-version', ['period' => 'month', 'starts_on' => '2027-02-01', 'version' => '2'])->assertFailed();
    expect(LeagueMonth::query()->findOrFail($month->id)->rules_version)->toBe(1);
});
