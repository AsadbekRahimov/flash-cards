<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Models\TelegramGroup;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which groups get an announcement (docs/41 §2.3): ONE definition for the preview count of `/admin`, the insert of the launch and
 * the step to `sending` of the broadcast ({@see eligibleSql()}), so the number shown is the number sent to.
 *
 * A group is a recipient while the platform accepted it (`status = 'active'`: a `pending` group - the bot was added but nobody
 * activated it in `/admin` - gets no news, a `disabled` one lost the bot) and the bot's own last `my_chat_member` did not say
 * `left` / `kicked` (`bot_status` NULL - a row older than K2 - counts as in). The chat id is a group's (negative).
 */
#[Scoped]
final class BroadcastGroupQuery
{
    /** @return Builder<TelegramGroup> */
    public function for(?int $fromId = null, ?int $toId = null): Builder
    {
        $query = TelegramGroup::query()->whereRaw(self::eligibleSql('telegram_groups'));

        if ($fromId !== null && $toId !== null) {
            $query->whereBetween('telegram_groups.id', [$fromId, $toId]);
        }

        return $query;
    }

    /** The preview number of `/admin`: one `count(*)`. */
    public function count(): int
    {
        return $this->for()->toBase()->count();
    }

    /**
     * "The bot can post in this group", plain SQL over the alias `$alias` of `telegram_groups` - column names and constants only.
     *
     * @param  literal-string  $alias
     * @return literal-string
     */
    public static function eligibleSql(string $alias): string
    {
        return "{$alias}.status = 'active' AND ({$alias}.bot_status IS NULL OR {$alias}.bot_status NOT IN ('left', 'kicked')) "
            ."AND {$alias}.chat_id < 0";
    }
}
