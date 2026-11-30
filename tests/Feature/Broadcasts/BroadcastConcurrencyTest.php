<?php

declare(strict_types=1);

/*
 * docs/41 §4.2-4.4, real races: forked processes, each with its own PostgreSQL connection, released at the same instant - the twin of
 * PollConcurrencyTest for the announcements.
 *  - several workers broadcast one announcement to learners AND groups: every recipient gets exactly one message, also when the
 *    leases run out mid-batch and the workers fight over the same rows;
 *  - a stop while the workers send: at most the message each worker had started goes out, nothing pending stays;
 *  - the same announcement launched by several administrators at once: one launch, one row per recipient;
 *  - several `broadcasts:sweep` at once over a stalled broadcast: one job per chain slot, none more while they wait.
 * Needs committed rows (DatabaseTruncation), PostgreSQL and pcntl/posix.
 */

use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Services\BroadcastDeliverySender;
use App\Domain\Broadcasts\Services\BroadcastLauncher;
use App\Domain\Broadcasts\Services\BroadcastSweeper;
use App\Domain\Telegram\Contracts\TelegramClient;
use App\Jobs\SendBroadcastBatchJob;
use App\Models\Broadcast;
use App\Models\BroadcastDelivery;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Broadcasts\BroadcastFixtures;
use Tests\Support\FakeTelegramClient;
use Tests\Support\ForkSafe;

$broadcastsOnPostgres = (getenv('DB_CONNECTION') ?: 'sqlite') === 'pgsql';

if (! $broadcastsOnPostgres || ! function_exists('pcntl_fork') || ! function_exists('posix_kill')) {
    it('keeps every broadcast delivery unique under real parallel processes', function (): void {})
        ->skip('Requires PostgreSQL (DB_CONNECTION=pgsql) and pcntl/posix: real parallel processes.');

    return;
}

uses(DatabaseTruncation::class);

beforeEach(function (): void {
    config(['broadcasts.send_per_second' => 0, 'telegram.outbound.sync_wait_ms' => 0, 'broadcasts.batch_size' => 10, 'broadcasts.lease_seconds' => 300]);
    $this->tg = new FakeTelegramClient;
    app()->instance(TelegramClient::class, $this->tg);
});

afterEach(function (): void {
    ForkSafe::releaseConnections();
    DB::reconnect();
    $this->truncateTablesForAllConnections();
});

/**
 * @param  list<callable(): mixed>  $tasks
 * @return list<array{ok: bool, result?: mixed, error?: string}>
 */
function broadcastRunInParallel(array $tasks, float $startIn = 0.5): array
{
    ForkSafe::releaseConnections();

    $dir = sys_get_temp_dir().'/lexiflow-broadcast-race-'.getmypid().'-'.bin2hex(random_bytes(4));
    mkdir($dir, 0700, true);
    $startAt = microtime(true) + $startIn;
    $pids = [];

    foreach ($tasks as $i => $task) {
        $pid = pcntl_fork();
        if ($pid === -1) {
            throw new RuntimeException('pcntl_fork failed');
        }

        if ($pid === 0) {
            $out = ['ok' => false, 'error' => 'no result'];
            try {
                ForkSafe::releaseConnections();
                DB::reconnect();
                while (microtime(true) < $startAt) {
                    usleep(200);
                }
                $out = ['ok' => true, 'result' => $task()];
            } catch (Throwable $e) {
                $out = ['ok' => false, 'error' => $e::class.': '.$e->getMessage()];
            } finally {
                file_put_contents("{$dir}/{$i}.json", json_encode($out));
                DB::disconnect();
                posix_kill(posix_getpid(), SIGKILL);
            }
        }

        $pids[$i] = $pid;
    }

    $results = [];
    foreach ($pids as $i => $pid) {
        pcntl_waitpid($pid, $status);
        $raw = @file_get_contents("{$dir}/{$i}.json");
        $results[$i] = $raw === false ? ['ok' => false, 'error' => 'worker died without a result'] : json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        @unlink("{$dir}/{$i}.json");
    }
    @rmdir($dir);

    ForkSafe::releaseConnections();
    DB::reconnect();

    return $results;
}

/** A worker: batches until its chain ends; returns the chats it sent to. */
function broadcastWorker(int $broadcastId, FakeTelegramClient $tg, int $sendMicros): Closure
{
    return function () use ($broadcastId, $tg, $sendMicros): array {
        $tg->beforeSend = static function () use ($sendMicros): void {
            usleep($sendMicros);
        };
        $sender = app(BroadcastDeliverySender::class);
        for ($guard = 0; $guard < 500; $guard++) {
            $outcome = $sender->sendBatch($broadcastId, 60);
            if (! $outcome->more) {
                break;
            }
        }

        return array_column($tg->textMessages, 'chat_id');
    };
}

it('sends every learner and group exactly one message when four workers broadcast one announcement', function (): void {
    $broadcast = BroadcastFixtures::launched(50, [], 10);

    $results = broadcastRunInParallel(array_fill(0, 4, broadcastWorker($broadcast->id, $this->tg, 2000)));

    $chats = [];
    foreach ($results as $r) {
        expect($r['ok'])->toBeTrue($r['error'] ?? '');
        $chats = [...$chats, ...$r['result']];
    }

    expect($chats)->toHaveCount(60)
        ->and(array_unique($chats))->toHaveCount(60)
        ->and(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->where('status', 'sent')->count())->toBe(60)
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent)
        ->and(count(array_filter($results, fn (array $r): bool => $r['result'] !== [])))->toBeGreaterThan(1);
});

it('sends each row once when the leases run out mid-batch and the workers fight over the same rows', function (): void {
    config(['broadcasts.batch_size' => 40, 'broadcasts.lease_seconds' => 1]);
    $broadcast = BroadcastFixtures::launched(40);

    $results = broadcastRunInParallel(array_fill(0, 3, broadcastWorker($broadcast->id, $this->tg, 60_000)));

    $chats = [];
    foreach ($results as $r) {
        expect($r['ok'])->toBeTrue($r['error'] ?? '');
        $chats = [...$chats, ...$r['result']];
    }

    expect($chats)->toHaveCount(40)
        ->and(array_unique($chats))->toHaveCount(40)
        ->and(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->where('status', 'sent')->count())->toBe(40);
});

it('stops a broadcast while two workers send: at most the started messages go out, nothing stays pending', function (): void {
    config(['broadcasts.batch_size' => 5]);
    $broadcast = BroadcastFixtures::launched(40);
    $admin = BroadcastFixtures::admin(null);

    $stopper = function () use ($broadcast, $admin): int {
        usleep(400_000);
        app(BroadcastLauncher::class)->cancel(Broadcast::query()->findOrFail($broadcast->id), $admin);

        return BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->whereIn('status', ['sent', 'sending'])->count();
    };

    $results = broadcastRunInParallel([broadcastWorker($broadcast->id, $this->tg, 30_000), broadcastWorker($broadcast->id, $this->tg, 30_000), $stopper]);

    foreach ($results as $r) {
        expect($r['ok'])->toBeTrue($r['error'] ?? '');
    }
    $sentAtStop = $results[2]['result'];
    $sent = count($results[0]['result']) + count($results[1]['result']);
    $rows = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false);

    expect($broadcast->fresh()?->status)->toBe(BroadcastStatus::Cancelled)
        ->and($sent)->toBeGreaterThan(0)
        ->and($sent)->toBeLessThan(40)
        ->and($sent)->toBeLessThanOrEqual($sentAtStop + 2)
        ->and((clone $rows)->where('status', 'sent')->count())->toBe($sent)
        ->and((clone $rows)->whereIn('status', ['pending', 'sending'])->count())->toBe(0)
        ->and((clone $rows)->where('status', 'skipped')->count())->toBe(40 - $sent);
});

it('launches an announcement once when several administrators launch it at the same time', function (): void {
    BroadcastFixtures::learners(30);
    BroadcastFixtures::groups(5);
    $broadcast = BroadcastFixtures::broadcast(['to_groups' => true]);
    BroadcastFixtures::tested($broadcast);
    $admins = [BroadcastFixtures::admin(null), BroadcastFixtures::admin(null), BroadcastFixtures::admin(null), BroadcastFixtures::admin(null)];
    Queue::fake();

    $results = broadcastRunInParallel(array_map(
        fn ($admin): Closure => fn (): bool => app(BroadcastLauncher::class)->launch(Broadcast::query()->findOrFail($broadcast->id), $admin),
        $admins,
    ));

    $rows = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false);
    expect(array_column($results, 'ok'))->toBe([true, true, true, true])
        ->and(count(array_filter(array_column($results, 'result'))))->toBe(1)
        ->and((clone $rows)->count())->toBe(35)
        ->and((clone $rows)->whereNotNull('learner_id')->distinct()->count('learner_id'))->toBe(30)
        ->and((clone $rows)->whereNotNull('telegram_group_id')->distinct()->count('telegram_group_id'))->toBe(5)
        ->and($broadcast->fresh()?->recipient_count)->toBe(35)
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sending);
});

it('queues one job per chain slot when several sweeps restart a stalled broadcast at once, and nothing on the next sweeps', function (): void {
    config(['cache.default' => 'redis', 'broadcasts.workers' => 3]);
    Cache::forgetDriver();
    $broadcast = BroadcastFixtures::launched(6, ['launched_at' => now()]);
    Queue::fake();

    $sweep = fn (int $minutes): Closure => function () use ($minutes): array {
        app(BroadcastSweeper::class)->sweep(CarbonImmutable::now()->addMinutes($minutes));

        return array_map(fn (SendBroadcastBatchJob $job): int => $job->slot, Queue::pushed(SendBroadcastBatchJob::class)->all());
    };

    $first = broadcastRunInParallel(array_fill(0, 4, $sweep(6)));
    $second = broadcastRunInParallel(array_fill(0, 4, $sweep(11)));

    $slots = [];
    foreach ([...$first, ...$second] as $r) {
        expect($r['ok'])->toBeTrue($r['error'] ?? '');
    }
    foreach ($first as $r) {
        $slots = [...$slots, ...$r['result']];
    }
    sort($slots);

    expect($slots)->toBe([0, 1, 2])
        ->and(array_merge(...array_column($second, 'result')))->toBe([]);

    BroadcastFixtures::forgetChains($broadcast->id);
});
