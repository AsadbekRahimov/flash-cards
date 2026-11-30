<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Broadcasts\Enums\BroadcastKind;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Support\PostLink;
use Database\Factories\BroadcastFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An announcement from `/admin` (docs/41 §3): the administrator's own message (text ru/uz, an optional picture, one optional URL
 * button) or a channel post forwarded as it is, sent to the learners' private chats and/or the groups with the bot. The services
 * are in `App\Domain\Broadcasts`. After the launch only the title changes.
 *
 * @property int $id
 * @property string $title
 * @property BroadcastKind $kind
 * @property array{ru: string, uz: string}|null $text
 * @property string|null $image_path file on the private `local` disk, under `broadcasts/`
 * @property string|null $image_file_id Telegram's `file_id` after the first successful send
 * @property array{label: array{ru: string, uz: string}, url: string}|null $button
 * @property string|null $source_url the link as typed
 * @property string|null $source_chat `@username` or `-100…` of the source channel
 * @property int|null $source_message_id
 * @property int|null $source_chat_id the numeric id of the source channel once `getChat` answered (the test send)
 * @property bool $to_learners
 * @property bool $to_groups
 * @property array<string, mixed> $audience `{plan, locales, course_ids, region_codes, onboarded_only}` (the learners)
 * @property BroadcastStatus $status
 * @property Carbon|null $launched_at
 * @property Carbon|null $finished_at `sending → sent`, or the stop
 * @property int|null $created_by_user_id
 * @property int|null $launched_by_user_id
 * @property int|null $recipient_count rows inserted at launch (learners + groups); NULL on a `sending` row = the insert has not finished
 * @property array<string, mixed>|null $totals the statuses by kind, snapshot before the prune
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Broadcast extends Model
{
    /** @use HasFactory<BroadcastFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'title', 'kind', 'text', 'image_path', 'image_file_id', 'button', 'source_url', 'source_chat', 'source_message_id',
        'source_chat_id', 'to_learners', 'to_groups', 'audience', 'status', 'launched_at', 'finished_at', 'created_by_user_id',
        'launched_by_user_id', 'recipient_count', 'totals',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'kind' => 'message',
        'status' => 'draft',
        'to_learners' => true,
        'to_groups' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'kind' => BroadcastKind::class,
            'text' => 'array',
            'button' => 'array',
            'source_message_id' => 'integer',
            'source_chat_id' => 'integer',
            'to_learners' => 'boolean',
            'to_groups' => 'boolean',
            'audience' => 'array',
            'status' => BroadcastStatus::class,
            'launched_at' => 'datetime',
            'finished_at' => 'datetime',
            'created_by_user_id' => 'integer',
            'launched_by_user_id' => 'integer',
            'recipient_count' => 'integer',
            'totals' => 'array',
        ];
    }

    /** @return HasMany<BroadcastDelivery, $this> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(BroadcastDelivery::class);
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function launchedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'launched_by_user_id');
    }

    public function isForward(): bool
    {
        return $this->kind === BroadcastKind::Forward;
    }

    /** Whether the message carries a picture (by `file_id` or by upload). */
    public function hasPicture(): bool
    {
        return ! $this->isForward() && ($this->image_file_id !== null || ($this->image_path !== null && $this->image_path !== ''));
    }

    /** The link to the source post as an absolute `href` (`source_url` is stored as typed, maybe without `https://`); null when it is no post link. */
    public function sourceHref(): ?string
    {
        return $this->source_url === null ? null : PostLink::parse($this->source_url)?->href();
    }
}
