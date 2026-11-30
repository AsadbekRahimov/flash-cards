<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Broadcasts\Enums\BroadcastKind;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Models\Broadcast;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Broadcast> */
class BroadcastFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'title' => 'Объявление '.fake()->unique()->numberBetween(1, 1_000_000),
            'kind' => BroadcastKind::Message,
            'text' => ['ru' => 'Новый раздел фраз уже в приложении!', 'uz' => "Yangi iboralar bo'limi ilovada!"],
            'button' => null,
            'to_learners' => true,
            'to_groups' => false,
            'audience' => ['plan' => 'all', 'locales' => [], 'course_ids' => [], 'region_codes' => [], 'onboarded_only' => true],
            'status' => BroadcastStatus::Draft,
        ];
    }

    /**
     * A channel post to forward: `t.me/<channel>/<id>`, with the numeric id of the channel as a test send stores it (the launch needs
     * it). A test send on the fake client replaces the id by what its `getChat` answers.
     */
    public function forward(string $url = 'https://t.me/muhrla_news/123', ?int $sourceChatId = -1001234567890): static
    {
        return $this->state(fn (): array => [
            'kind' => BroadcastKind::Forward,
            'text' => null,
            'button' => null,
            'image_path' => null,
            'source_url' => $url,
            'source_chat' => '@muhrla_news',
            'source_message_id' => 123,
            'source_chat_id' => $sourceChatId,
        ]);
    }

    /** With the one URL button. */
    public function withButton(string $url = 'https://muhrla.uz/news'): static
    {
        return $this->state(fn (): array => ['button' => ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => $url]]);
    }

    public function toGroups(bool $learnersToo = true): static
    {
        return $this->state(fn (): array => ['to_learners' => $learnersToo, 'to_groups' => true]);
    }

    /** Launched: the broadcast is running. */
    public function sending(): static
    {
        return $this->state(fn (): array => ['status' => BroadcastStatus::Sending, 'launched_at' => now()]);
    }

    public function sent(): static
    {
        return $this->state(fn (): array => [
            'status' => BroadcastStatus::Sent,
            'launched_at' => now()->subDay(),
            'finished_at' => now(),
            'recipient_count' => 0,
        ]);
    }
}
