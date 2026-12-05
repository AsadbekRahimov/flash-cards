<?php

declare(strict_types=1);

use App\Domain\Operations\Services\SchedulerHeartbeat;
use App\Jobs\QueueHeartbeatJob;
use App\Jobs\WarmOpenSpeedJob;
use App\Models\NotificationLog;
use App\Models\ProductEvent;
use App\Models\TelegramLinkToken;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Liveness marker for GET /health/ready: stale heartbeat (> 3 min) = scheduler is down.
Schedule::call(fn () => app(SchedulerHeartbeat::class)->beat())
    ->name('ops:scheduler-heartbeat')
    ->everyMinute();

// Worker liveness for GET /health/ready: a tiny job per monitored queue; it only writes the
// heartbeat when a worker really consumes that queue (operations.readiness.heartbeat_queues).
Schedule::call(function (): void {
    foreach ((array) config('operations.readiness.heartbeat_queues', []) as $queue) {
        if (is_string($queue) && $queue !== '') {
            QueueHeartbeatJob::dispatch($queue);
        }
    }
})
    ->name('ops:queue-heartbeat')
    ->everyMinute();

// Close exams whose `ends_at` passed more than a minute ago and post the
// group leaderboard. See CloseExpiredExams for idempotency guarantees.
Schedule::command('exams:close-expired')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Personal sessions past `expires_at` and stale group sessions get `done_reason = expired`
// (docs/12 §7.6). A plain UPDATE, so overlapping or repeated runs are harmless.
Schedule::command('training:close-expired')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Solo practice sessions past `expires_at` become finished / expired and let go of the learner's "one active session"
// (docs/16 §6.1, §8.6). One conditional UPDATE per session, so overlapping or repeated runs are harmless.
Schedule::command('practice:close-expired')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// The runs of the game past `expires_at` become finished / expired and let go of the learner's "one active run" (docs/18 §12.2.1, §12.5.1):
// one conditional UPDATE per run, so overlapping or repeated runs are harmless.
Schedule::command('game:close-expired')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// The class caravans whose week has ended become finished and their summary is queued (docs/18 §12.11): one transaction per caravan,
// read again under its lock, the summary posted exactly once by the job - a repeated or parallel run changes nothing.
Schedule::command('game:class-caravans-close')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// The friends' cups of the groups (docs/33 §3.2): drafts expire, cups start at their midnight (or wait a day for a second player),
// tomorrow's snapshots are built, abandoned attempts close, cups finish 30 minutes after their last day - each step under the lock of
// its cup, so a repeated or parallel run changes nothing twice.
Schedule::command('cups:advance')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// The messages of the cups in their chats (docs/33 §3.2, §6.4): the daily summaries (only with new results), the edits of the cards
// (only with news, at most once in 5 minutes per card) and the outbox (stuck `sending` → `unknown`, `pending` queued again). Every
// message is claimed by a conditional UPDATE before it is sent, so a repeated or parallel run posts nothing twice.
Schedule::command('cups:post-summaries')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('cups:refresh-cards')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('cups:send-outbox')
    ->everyMinute()
    ->withoutOverlapping();

// The duels of the cups (docs/33 §5.7, D1): open challenges past their 10 minutes expire (one statement per batch), duels whose battle
// is over and that no job has scored are scored - each under the lock of its duel, so a repeated or parallel run scores nothing twice.
Schedule::command('cups:sweep-duels')
    ->everyMinute()
    ->withoutOverlapping();

// Battles (docs/16 §8.6): expired invitations are closed, the matches that are on move by the clock (absence, deadlines,
// the end) - one row lock per match, the same `BattleClock::advance` the polls run, so a repeated or parallel run changes nothing.
Schedule::command('practice:battles-sweep')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

// Poll broadcasts (docs/35 O3): rows stuck in `sending` become `unknown` (never sent twice), an unfinished launch insert is resumed,
// dead job chains restart, finished polls go `sent`. Idempotent (conditional UPDATEs), so overlap or a repeat changes nothing.
Schedule::command('polls:sweep')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// Polls whose `closes_at` has come are closed (docs/35 O7): status, `results_snapshot`, audit. The taps already answer "closed" from
// `closes_at` on; the closing is under the poll's row lock, so a repeated or parallel run (or a click on «Закрыть») closes once.
Schedule::command('polls:close-due')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// The answers of polls closed or stopped more than `polls.retention_days` (365) ago (docs/35 §1.5 "Приватность"): votes and deliveries
// in chunks, each its own short transaction; the poll and its totals stay. Away from the backups, the prune and the purge.
Schedule::command('polls:prune')
    ->dailyAt('03:50')
    ->withoutOverlapping(30);

// Announcement broadcasts (docs/41 §4.5): the twin of polls:sweep for `broadcast_deliveries` - stuck rows, unfinished inserts, dead
// chains, expired / stopped broadcasts, `sending → sent`. Idempotent (conditional UPDATEs).
Schedule::command('broadcasts:sweep')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// The delivery rows of announcements finished more than `broadcasts.retention_days` (180) ago (docs/41 §2.8): the totals are
// written to the broadcast first, then the rows go in chunks. Away from the poll prune and the backups.
Schedule::command('broadcasts:prune')
    ->dailyAt('04:05')
    ->withoutOverlapping(30);

// Friend challenges (docs/13 §7.5): active ones past `ends_at` are scored from learner_daily_stats and finished,
// unanswered pending ones expire. Idempotent: the claim is a conditional UPDATE, so a repeated run raises nothing twice.
Schedule::command('challenges:close-due')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Time-based subscription transitions (period end -> past_due / expired),
// docs/12 §5.6. Idempotent: every row is re-checked under lockForUpdate.
Schedule::command('subscriptions:expire')
    ->hourly()
    ->withoutOverlapping();

// Pending payment orders past their TTL become `expired` (docs/13 §4.4): a plain UPDATE without
// subject locks, so overlapping or repeated runs are harmless.
Schedule::command('billing:expire-orders')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Renewal reminders (docs/13 §4.4): 3 and 1 day before a non-renewing period ends. 06:00 UTC = 11:00
// in Tashkent. Idempotent: the markers live in `subscriptions.meta.renewal_reminders`, so a re-run
// (or a second scheduler) raises nothing twice.
Schedule::command('subscriptions:remind-expiring')
    ->dailyAt('06:00')
    ->withoutOverlapping();

// The offers of Pro after the welcome trial (docs/34 §2д): on the day it ended and 3 / 10 days after, between 11:00 and 19:00 of the
// learner's clock - hence hourly. A repeated run queues the same jobs again, harmless: the marker of each step is the sender's.
Schedule::command('billing:trial-offers')
    ->hourly()
    ->withoutOverlapping();

// The daily goal above the limit of the plan (Pro ended) comes down for the learners who do not open the Mini App (docs/34 §2б.2): one
// row lock per learner, re-checked under it, so a repeated or parallel run changes nothing. Lowering only; the return is lazy.
Schedule::command('learners:enforce-goal-limits')
    ->dailyAt('03:00')
    ->withoutOverlapping();

// Repair path of the group -> organization membership hook (docs/13 §2.3): any learner in a
// group of an organization without a membership row gets one (joined_via = group). Idempotent.
Schedule::command('organizations:sync-members')
    ->hourly()
    ->withoutOverlapping();

// Assignment snapshots + group reminders 24 h before the deadline (docs/13 §1.4). Idempotent:
// the one-time posts are claimed by conditional UPDATEs (`announced_at` / `reminded_at`).
Schedule::command('assignments:refresh')
    ->everyThirtyMinutes()
    ->withoutOverlapping(20)
    ->runInBackground();

// League weeks (docs/13 §7.3): Monday 00:00 in the league time zone closes the week that just
// ended (final standings group by group, promotions, result DMs in batches through the global send
// budget); 00:05 is the safety run of the same entry — one mutex, so it is skipped while 00:00 is
// still working and only does something when that run failed or was missed. Runs daily so a missed
// Monday is caught up the next night; idempotent by `league_weeks.status` and `league_groups.closed_at`.
Schedule::command('leagues:close-week')
    ->cron('0,5 0 * * *')
    ->timezone((string) config('leagues.timezone', 'Asia/Tashkent'))
    ->withoutOverlapping(30)
    ->runInBackground();

// Monthly rating (docs/13 §7.6): the materialised scores of the open months are recomputed from the day rows every ten
// minutes (the recently active learners only; one statement per month, nothing in the review transaction).
Schedule::command('leagues:refresh-month')
    ->everyTenMinutes()
    ->withoutOverlapping(9)
    ->runInBackground();

// The close of a month: `close_delay_minutes` after the 1st 00:00 in the league zone (03:00 by default - the lagging local
// evenings west of the zone are counted), and a safety run five minutes later on the same mutex; runs daily, so a missed
// 1st is caught up the next night. Idempotent by `league_months.status`.
$monthCloseDelay = max(0, min(23 * 60, (int) config('leagues.monthly.close_delay_minutes', 180)));
Schedule::command('leagues:close-month')
    ->cron(sprintf('%d,%d %d * * *', $monthCloseDelay % 60, min(59, ($monthCloseDelay % 60) + 5), intdiv($monthCloseDelay, 60)))
    ->timezone((string) config('leagues.timezone', 'Asia/Tashkent'))
    ->withoutOverlapping(30)
    ->runInBackground();

// The retention of the word-points journal `score_credits` (docs/32 §2.7): nightly 04:40 in the league zone (away from the close of the
// week at 00:00 and of the month at 03:00, from the backups at :20); only days of closed months, batches without a long transaction.
Schedule::command('leagues:prune-score-credits')
    ->dailyAt('04:40')
    ->timezone((string) config('leagues.timezone', 'Asia/Tashkent'))
    ->withoutOverlapping(60);

// The product event `score.credited` (docs/32 S16): one summary of yesterday's rating day, 00:30 in the league zone (after the week's
// close at 00:00, before the month's at 03:00); a repeated run writes nothing.
Schedule::command('leagues:report-score-day')
    ->dailyAt('00:30')
    ->timezone((string) config('leagues.timezone', 'Asia/Tashkent'))
    ->withoutOverlapping(30);

// Referral rewards (docs/13 §7.1): re-queues the job of a referral left `activated` (not counted), or of a
// milestone reached and not granted, after a lost / failed job. Idempotent by the data.
Schedule::command('referrals:recover')
    ->everyThirtyMinutes()
    ->withoutOverlapping(20)
    ->runInBackground();

// Telegram's Stars ledger vs ours for the last 2 days (docs/13 §4.4): read-only, logs
// `billing.reconcile_missing*`; exits early while Stars is disabled.
Schedule::command('billing:reconcile-stars')
    ->dailyAt('04:30')
    ->withoutOverlapping();

// Personal reminders by the learner's local time (docs/12 §7.5): claims
// `learners.next_reminder_at <= now` with a conditional UPDATE, so a parallel or
// repeated run never reminds anyone twice.
Schedule::command('reminders:dispatch')
    ->everyFifteenMinutes()
    ->withoutOverlapping(10)
    ->runInBackground();

// The open speed of the Mini App on the dashboard of /admin (docs/20 §1.13): the scan of the timing marks of 7 days runs in a worker
// of the `low` queue, the widget only reads the result. Unique job, so a slow worker never gets a pile of them.
Schedule::job(new WarmOpenSpeedJob)
    ->name('analytics:warm-open-speed')
    ->everyThirtyMinutes();

// Retention of product_events and notifications_log (operations.*.retention_days), and of the used / expired one-time
// Telegram link tokens (30 days, TelegramLinkToken::RETENTION_DAYS).
Schedule::command('model:prune', ['--model' => [ProductEvent::class, NotificationLog::class, TelegramLinkToken::class]])->daily()->at('03:00');

// Final deletion of learners soft-deleted more than `learners.purge.after_days` (30) days ago (docs/03 §8 rule 2,
// docs/07 §10): personal and learning data go by FK cascade, payment records stay with the payer snapshot.
// Idempotent: a purge lock per run and a row lock per learner, so a repeated or parallel run deletes nothing twice.
Schedule::command('learners:purge-deleted')
    ->dailyAt('03:30')
    ->withoutOverlapping(60);

// The wallets of the game against their ledger (docs/18 §12.2.5): a report in the log, nothing is changed. Not 03:30 (the purge
// of learners runs then) and not 04:30 (the reconciliation of Stars).
Schedule::command('game:wallets-verify')
    ->dailyAt('04:10')
    ->withoutOverlapping(30);

// The nightly reconciliation of the word audio (docs/26 §5.6): words of the courses without a current file get their job (at most
// the default `--limit` per night), the insurance against a lost one. Not at the hours of the backups, the prune and the purge. Queues
// nothing while TTS is not configured or the characters of the month are spent; a repeated run only queues words still unvoiced.
Schedule::command('audio:reconcile')
    ->dailyAt('02:30')
    ->withoutOverlapping(60);

// The share cards (docs/36 §2б): cards unused for a month, the PNG cards of template 1 and leftovers of a killed render. Weekly,
// Monday 04:50 - away from the purge, the wallets check and the reconciliation of Stars. A removed card is drawn again on demand.
Schedule::command('achievements:prune-cards')
    ->weeklyOn(1, '04:50')
    ->withoutOverlapping(30);

// DB backups via spatie/laravel-backup: every 6 hours, database only (RPO <= 6 h; the code is in the image and nothing in storage
// needs a backup: audio is regenerable TTS). --isolated so a deploy's pre-migration backup and the schedule never run
// together (the lock lives in the default cache store). :20, away from the top-of-hour peak; the lock is shorter than the
// interval, so a killed run cannot block the next ones for a day.
Schedule::command('backup:run', ['--only-db', '--isolated'])
    ->cron('20 */6 * * *')
    ->withoutOverlapping(55);
Schedule::command('backup:clean')
    ->dailyAt('01:00')
    ->withoutOverlapping(55);
Schedule::command('backup:monitor')
    ->dailyAt('02:00');
