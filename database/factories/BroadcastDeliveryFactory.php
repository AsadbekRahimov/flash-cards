<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Broadcasts\Enums\BroadcastDeliveryStatus;
use App\Models\Broadcast;
use App\Models\BroadcastDelivery;
use App\Models\Learner;
use App\Models\TelegramGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BroadcastDelivery> */
class BroadcastDeliveryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'broadcast_id' => Broadcast::factory(),
            'learner_id' => Learner::factory(),
            'telegram_group_id' => null,
            // The recipient's own chat, as the launch insert copies it.
            'chat_id' => fn (array $attributes): int => match (true) {
                $attributes['learner_id'] !== null => (int) Learner::query()->whereKey($attributes['learner_id'])->value('telegram_user_id'),
                ($attributes['telegram_group_id'] ?? null) !== null => (int) TelegramGroup::query()->whereKey($attributes['telegram_group_id'])->value('chat_id'),
                default => fake()->unique()->numberBetween(100_000_000, 999_999_999),
            },
            'is_test' => false,
            'locale' => 'ru',
            'status' => BroadcastDeliveryStatus::Pending,
        ];
    }

    /** A delivery to a group with the bot. */
    public function toGroup(TelegramGroup|int|null $group = null): static
    {
        return $this->state(fn (): array => [
            'learner_id' => null,
            'telegram_group_id' => $group instanceof TelegramGroup ? $group->id : ($group ?? TelegramGroup::factory()),
        ]);
    }

    /** A test send to an administrator: no learner, no group, never in the totals. */
    public function test(?int $telegramUserId = null): static
    {
        return $this->state(fn (): array => [
            'learner_id' => null,
            'telegram_group_id' => null,
            'is_test' => true,
            'chat_id' => $telegramUserId ?? fake()->unique()->numberBetween(100_000_000, 999_999_999),
        ]);
    }

    public function sent(?int $messageId = null): static
    {
        return $this->state(fn (): array => [
            'status' => BroadcastDeliveryStatus::Sent,
            'message_id' => $messageId ?? fake()->numberBetween(1, 1_000_000),
            'sent_at' => now(),
        ]);
    }
}
