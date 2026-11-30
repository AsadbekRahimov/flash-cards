<?php

declare(strict_types=1);

namespace Tests\Support\Broadcasts;

use App\Domain\Broadcasts\Services\BroadcastLauncher;
use App\Jobs\SendBroadcastBatchJob;
use App\Models\Broadcast;
use App\Models\BroadcastDelivery;
use App\Models\Learner;
use App\Models\TelegramGroup;
use App\Models\User;
use Illuminate\Bus\UniqueLock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

/** Builders of the broadcast tests (docs/41). */
final class BroadcastFixtures
{
    /** @param array<string, mixed> $attributes */
    public static function broadcast(array $attributes = []): Broadcast
    {
        return Broadcast::factory()->create($attributes)->refresh();
    }

    /** A test delivery that reached an administrator: the launch needs one. */
    public static function tested(Broadcast $broadcast): BroadcastDelivery
    {
        return BroadcastDelivery::factory()->test()->sent()->create(['broadcast_id' => $broadcast->id]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return list<Learner>
     */
    public static function learners(int $count, array $attributes = []): array
    {
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = Learner::factory()->onboarded()->create($attributes);
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return list<TelegramGroup>
     */
    public static function groups(int $count, array $attributes = []): array
    {
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            $out[] = TelegramGroup::factory()->create($attributes);
        }

        return $out;
    }

    public static function admin(?int $telegramUserId = 555000111): User
    {
        return User::factory()->create(['telegram_user_id' => $telegramUserId]);
    }

    /**
     * A launched broadcast with `$learners` onboarded learners and `$groups` active groups, the chains NOT run (the queue is faked
     * during the launch).
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function launched(int $learners, array $attributes = [], int $groups = 0): Broadcast
    {
        self::learners($learners);
        self::groups($groups);
        $broadcast = self::broadcast($groups > 0 ? ['to_groups' => true, ...$attributes] : $attributes);
        self::tested($broadcast);

        $real = Queue::getFacadeRoot();
        Queue::fake();
        app(BroadcastLauncher::class)->launch($broadcast, self::admin(null));
        Queue::swap($real);
        self::forgetChains($broadcast->id);

        return $broadcast->refresh();
    }

    /** Frees the unique locks of the chain slots: what a worker does when it picks a queued job up. */
    public static function forgetChains(int $broadcastId, int $slots = 10): void
    {
        for ($slot = 0; $slot < $slots; $slot++) {
            Cache::lock(UniqueLock::getKey(new SendBroadcastBatchJob($broadcastId, 0, $slot)))->forceRelease();
        }
    }
}
