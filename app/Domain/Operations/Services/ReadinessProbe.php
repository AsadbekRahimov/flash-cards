<?php

declare(strict_types=1);

namespace App\Domain\Operations\Services;

use App\Domain\Content\Services\Tts\ConfiguredSpeechSynthesizer;
use App\Domain\Operations\DTO\ReadinessReport;
use App\Domain\Operations\Support\PureCache;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\Log;

/**
 * Dependency checks behind `GET /health/ready`.
 *
 * The report carries only "ok"/"degraded"/"fail" per check: exception messages,
 * hosts and versions are logged internally and never exposed to the caller.
 */
#[Scoped]
final class ReadinessProbe
{
    public function __construct(
        private readonly DatabaseManager $db,
        private readonly RedisFactory $redis,
        private readonly QueueManager $queues,
        private readonly SchedulerHeartbeat $heartbeat,
        private readonly QueueHeartbeat $queueHeartbeat,
    ) {}

    public function run(): ReadinessReport
    {
        $checks = [
            'db' => $this->guard('db', $this->checkDatabase(...)),
        ];

        $redisConnections = $this->redisConnections();
        if ($redisConnections !== []) {
            $checks['redis'] = $this->guard('redis', fn (): bool => $this->checkRedis($redisConnections));
        }

        // The second, evicting instance behind the pure cache (docs/19 §4.1) is its own check, and its loss is a
        // degradation, not a failure, as long as the pure store has somewhere to fall over to: the chain goes to the array
        // store and the application serves from the database, so the report says `degraded` and the endpoint stays 200 -
        // visible to the operator, no page. A pure store on Redis alone would throw on every call: that loss is a failure.
        // Skipped when the pure store is not on Redis (tests) or shares a connection with the first instance.
        $pureConnection = PureCache::redisConnection();
        if ($pureConnection !== null && ! in_array($pureConnection, $redisConnections, true)) {
            $alive = $this->guard('redis_cache', fn (): bool => $this->checkRedis([$pureConnection])) === ReadinessReport::OK;
            $checks['redis_cache'] = match (true) {
                $alive => ReadinessReport::OK,
                PureCache::hasFallback() => ReadinessReport::DEGRADED,
                default => ReadinessReport::FAIL,
            };
        }

        // Production must run with APP_DEBUG=false, have the bot username (Mini App links), the bot token and webhook secrets, and a TWA JWT secret of 32+ bytes.
        if (app()->isProduction()) {
            $checks['config'] = $this->guard('config', $this->checkConfig(...));
        }

        // A typo in TTS_DRIVER (docs/26 §5.1) or `deepgram` without DEEPGRAM_API_KEY (§10) breaks only the synthesis, the
        // application serves: `degraded`, shown only then.
        if (ConfiguredSpeechSynthesizer::misconfigured()) {
            Log::warning(ConfiguredSpeechSynthesizer::known() ? 'readiness.tts_key_missing' : 'readiness.tts_driver_unknown');
            $checks['tts'] = ReadinessReport::DEGRADED;
        }

        $checks['scheduler'] = $this->guard('scheduler', $this->checkScheduler(...));
        $checks['queue'] = $this->guard('queue', $this->checkQueue(...));

        return new ReadinessReport($checks);
    }

    /**
     * @param  callable(): bool  $check
     */
    private function guard(string $name, callable $check): string
    {
        try {
            if ($check()) {
                return ReadinessReport::OK;
            }
        } catch (\Throwable $e) {
            Log::warning('readiness.check_failed', [
                'check' => $name,
                'exception' => $e::class,
                'error' => $e->getMessage(),
            ]);

            return ReadinessReport::FAIL;
        }

        Log::warning('readiness.check_failed', ['check' => $name]);

        return ReadinessReport::FAIL;
    }

    private function checkDatabase(): bool
    {
        $this->db->select('select 1');

        return true;
    }

    /**
     * @param  list<string>  $connections
     */
    private function checkRedis(array $connections): bool
    {
        foreach ($connections as $connection) {
            // phpredis throws on failure; an explicit false is also a failure.
            if ($this->redis->connection($connection)->ping() === false) {
                return false;
            }
        }

        return true;
    }

    private function checkConfig(): bool
    {
        // APP_DEBUG=true in production shows stack traces with environment values to anyone.
        if (config('app.debug') === true) {
            Log::warning('readiness.config_failed', ['reason' => 'app.debug is enabled in production']);

            return false;
        }

        // The username builds group Mini App links; the secrets keep initData, the webhook URL and header unforgeable.
        foreach (['telegram.bot_username', 'telegram.bot_token', 'telegram.url_secret', 'telegram.header_secret'] as $key) {
            if (trim((string) config($key)) === '') {
                return false;
            }
        }

        return strlen((string) config('twa.jwt.secret')) >= 32;
    }

    private function checkScheduler(): bool
    {
        $lastBeat = $this->heartbeat->lastBeatAt();
        if ($lastBeat === null) {
            return false;
        }

        $maxAge = max(1, (int) config('operations.readiness.heartbeat_max_age_seconds', 180));

        return $lastBeat->greaterThanOrEqualTo(CarbonImmutable::now()->subSeconds($maxAge));
    }

    private function checkQueue(): bool
    {
        $threshold = (int) config('operations.readiness.queue_max_size', 1000);

        $queues = array_filter(
            (array) config('operations.readiness.queues', ['high', 'default']),
            'is_string',
        );

        foreach ($queues as $queue) {
            if ($this->queues->size($queue) > $threshold) {
                return false;
            }
        }

        return $this->checkWorkerHeartbeats();
    }

    /**
     * A worker must have processed the heartbeat job of each monitored queue recently.
     * Not applicable to sync/null drivers: there is no worker process to watch.
     */
    private function checkWorkerHeartbeats(): bool
    {
        $connection = (string) config('queue.default');
        if (in_array(config("queue.connections.{$connection}.driver"), ['sync', 'null'], true)) {
            return true;
        }

        $maxAge = max(1, (int) config('operations.readiness.queue_heartbeat_max_age_seconds', 300));
        $oldest = CarbonImmutable::now()->subSeconds($maxAge);

        $queues = array_filter(
            (array) config('operations.readiness.heartbeat_queues', []),
            'is_string',
        );

        foreach ($queues as $queue) {
            $lastBeat = $this->queueHeartbeat->lastBeatAt($queue);
            if ($lastBeat === null || $lastBeat->lessThan($oldest)) {
                Log::warning('readiness.queue_heartbeat_stale', ['queue' => $queue]);

                return false;
            }
        }

        return true;
    }

    /**
     * Redis connections that cache / queue actually use (empty = Redis not in play).
     *
     * @return list<string>
     */
    private function redisConnections(): array
    {
        $connections = [];

        $cacheStore = (string) config('cache.default');
        if (config("cache.stores.{$cacheStore}.driver") === 'redis') {
            $connections[] = (string) config("cache.stores.{$cacheStore}.connection", 'default');
        }

        $queueConnection = (string) config('queue.default');
        if (config("queue.connections.{$queueConnection}.driver") === 'redis') {
            $connections[] = (string) config("queue.connections.{$queueConnection}.connection", 'default');
        }

        return array_values(array_unique($connections));
    }
}
