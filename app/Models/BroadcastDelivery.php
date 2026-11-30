<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Broadcasts\Enums\BroadcastDeliveryStatus;
use Database\Factories\BroadcastDeliveryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One recipient of an announcement (docs/41 §3): a learner (private chat) or a group with the bot; a test send to an administrator
 * has neither (`is_test`). Inserted at launch, sent at most once. Goes away with its learner / group.
 *
 * @property int $id
 * @property int $broadcast_id
 * @property int|null $learner_id
 * @property int|null $telegram_group_id
 * @property int $chat_id
 * @property bool $is_test
 * @property string $locale
 * @property BroadcastDeliveryStatus $status
 * @property int|null $message_id
 * @property Carbon|null $sent_at
 * @property string|null $error_code
 * @property Carbon|null $claimed_at leased by a worker (`pending`) / the step to `sending`
 */
class BroadcastDelivery extends Model
{
    /** @use HasFactory<BroadcastDeliveryFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'broadcast_id', 'learner_id', 'telegram_group_id', 'chat_id', 'is_test', 'locale', 'status', 'message_id', 'sent_at',
        'error_code', 'claimed_at',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'pending',
        'is_test' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'broadcast_id' => 'integer',
            'learner_id' => 'integer',
            'telegram_group_id' => 'integer',
            'chat_id' => 'integer',
            'is_test' => 'boolean',
            'status' => BroadcastDeliveryStatus::class,
            'message_id' => 'integer',
            'sent_at' => 'datetime',
            'claimed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Broadcast, $this> */
    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class);
    }

    /** @return BelongsTo<Learner, $this> */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    /** @return BelongsTo<TelegramGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(TelegramGroup::class, 'telegram_group_id');
    }
}
