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
use App\Domain\Operations\Support\PureCache;
use App\Models\AuditLog;
use App\Models\LeagueMonth;
use App\Models\LeagueMonthScore;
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
        ->and(AuditLog::query()->where('action', LeagueSetPeriodVersion::ACTION)->sole()->meta)->toMatchArray(['period' => 'week', 'starts_on' => '2027-02-01', 'from' => 2, 'to' => 1, 'forced' => false]);
    // v1: the points of the table are the formula over the day statistics (10 reviews), not the 50 of the v2 day.
    $standing = $leagues->standings($group->refresh(), CarbonImmutable::now())->first();
    expect($standing->points)->not->toBe(50)->and($standing->points)->toBeGreaterThan(0);
});

it('forgets the cached v2 standings of the groups of the week on the way back, and warns while the mode is still live', function (): void {
    $learner = Learner::factory()->create();
    $leagues = app(LeagueService::class);
    $member = $leagues->place($learner, CarbonImmutable::now(), ScoreCategory::Free);
    LearnerScoreDay::factory()->on('2027-02-02')->create(['learner_id' => $learner->id, 'week_points' => 50, 'month_points' => 50]);
    LearnerDailyStats::factory()->create(['learner_id' => $learner->id, 'date' => '2027-02-02', 'reviews_count' => 10, 'correct_count' => 10, 'new_words_count' => 0]);
    $group = $member->group;
    expect($leagues->standings($group, CarbonImmutable::now())->first()->points)->toBe(50); // the v2 standings, cached

    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => '2027-02-01', 'version' => '1'])
        ->expectsOutputToContain('cached standings of the groups of the week are forgotten')
        ->expectsOutputToContain('leagues.scoring.mode is still `live`')
        ->assertSuccessful();

    expect($leagues->standings($group->refresh(), CarbonImmutable::now())->first()->points)->toBe(20); // v1 at once: 10 + 10

    config()->set('leagues.scoring.mode', 'off');
    app(LeagueService::class)->currentWeek(CarbonImmutable::now()->addWeek());
    LeagueWeek::query()->whereDate('starts_on', '2027-02-08')->update(['rules_version' => 2]);
    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => '2027-02-08', 'version' => '1'])
        ->doesntExpectOutputToContain('still `live`')
        ->assertSuccessful();
});

it('refuses the way up from v1 to v2 of an open period unless forced: the learners of the period are fixed on v1', function (): void {
    config()->set('leagues.scoring.mode', 'off');
    $week = app(LeagueService::class)->currentWeek(CarbonImmutable::now());
    expect($week->rules_version)->toBe(1);
    config()->set('leagues.scoring.mode', 'live');

    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => '2027-02-01', 'version' => '2'])
        ->expectsOutputToContain('the way up to v2 is refused')
        ->assertFailed();
    expect(LeagueWeek::query()->findOrFail($week->id)->rules_version)->toBe(1)
        ->and(AuditLog::query()->count())->toBe(0);

    $this->artisan('leagues:set-period-version', ['period' => 'week', 'starts_on' => '2027-02-01', 'version' => '2', '--force' => true])->assertSuccessful();
    expect(LeagueWeek::query()->findOrFail($week->id)->rules_version)->toBe(2)
        ->and(AuditLog::query()->where('action', LeagueSetPeriodVersion::ACTION)->sole()->meta)->toMatchArray(['from' => 1, 'to' => 2, 'forced' => true]);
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

    // The v2 sums of the month: a learner with a v2 row and no day of statistics would keep it and be read as v1 - the rows go, the
    // tops are forgotten, the refresh rebuilds from the statistics.
    $learner = Learner::factory()->create();
    LearnerScoreDay::factory()->on('2027-02-02')->create(['learner_id' => $learner->id, 'week_points' => 50, 'month_points' => 50]);
    $months->refresh($month, CarbonImmutable::now(), full: true);
    expect(LeagueMonthScore::query()->where('league_month_id', $month->id)->count())->toBe(1);
    PureCache::store()->put(MonthlyRatingService::topKeys($month->id)[0], ['stale'], 120);

    $this->artisan('leagues:set-period-version', ['period' => 'month', 'starts_on' => '2027-02-01', 'version' => '1'])
        ->expectsOutputToContain('1 rows of league_month_scores dropped')
        ->expectsOutputToContain('leagues:refresh-month --full')
        ->assertSuccessful();
    expect(LeagueMonth::query()->findOrFail($month->id)->rules_version)->toBe(1)
        ->and(LeagueMonthScore::query()->where('league_month_id', $month->id)->count())->toBe(0)
        ->and(PureCache::store()->get(MonthlyRatingService::topKeys($month->id)[0]))->toBeNull();

    // The v1 refresh builds the month from the statistics: the learner without a day of statistics has no row.
    LearnerDailyStats::factory()->create(['learner_id' => Learner::factory()->create()->id, 'date' => '2027-02-02', 'reviews_count' => 10, 'correct_count' => 10, 'new_words_count' => 0]);
    $months->refresh($month->refresh(), CarbonImmutable::now(), full: true);
    expect(LeagueMonthScore::query()->where('league_month_id', $month->id)->pluck('points')->all())->toBe([20])
        ->and(LeagueMonthScore::query()->where('league_month_id', $month->id)->where('learner_id', $learner->id)->exists())->toBeFalse();

    LeagueMonth::query()->whereKey($month->id)->update(['status' => 'pending_review']);
    $this->artisan('leagues:set-period-version', ['period' => 'month', 'starts_on' => '2027-02-01', 'version' => '2'])->assertFailed();
    expect(LeagueMonth::query()->findOrFail($month->id)->rules_version)->toBe(1);
});
