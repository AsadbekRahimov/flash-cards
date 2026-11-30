<?php

declare(strict_types=1);

namespace App\Domain\Broadcasts\Services;

use App\Domain\Broadcasts\Enums\BroadcastDeliveryStatus;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Exceptions\BroadcastLaunchException;
use App\Domain\Broadcasts\Support\BroadcastButton;
use App\Domain\Telegram\Exceptions\TelegramApiException;
use App\Domain\Telegram\Exceptions\TelegramForbiddenException;
use App\Domain\Telegram\Services\DmReachability;
use App\Domain\Telegram\Services\PollMessenger;
use App\Domain\Telegram\Services\TelegramMessageRateLimiter;
use App\Models\Broadcast;
use App\Models\BroadcastDelivery;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;
use InvalidArgumentException;

/**
 * The test send of `/admin` (docs/41 §4.1): the announcement goes to the administrator's own Telegram (`users.telegram_user_id`) as
 * a delivery with `is_test = true` and no recipient - the whole path is checked live, the first upload stores `image_file_id`, and for
 * a forward the source is verified first ({@see BroadcastSourceChecker::verify()}: the channel is seen, the bot is its administrator,
 * the post exists). A launch needs at least one test delivery that reached (`sent`).
 *
 * The same at-most-once rule as the broadcast: the row is written `sending` before the Telegram call and finished after it. It
 * answers an administrator's click, so it does not wait for the bot's budget, it is only counted in it. A Telegram refusal of the
 * recipient does not throw: the returned delivery carries the status. A refusal that is about the source (the post was deleted,
 * the content is protected) throws {@see BroadcastLaunchException} with the reason - that is the clear error the owner asked for.
 */
#[Scoped]
final class BroadcastTestSender
{
    public function __construct(
        private readonly BroadcastDeliverySender $sender,
        private readonly BroadcastMessenger $messenger,
        private readonly BroadcastSourceChecker $source,
        private readonly TelegramMessageRateLimiter $outbound,
        private readonly DmReachability $reachability,
    ) {}

    /** @throws BroadcastLaunchException no linked Telegram, a finished broadcast, a text / button / picture / source that cannot go out */
    public function send(Broadcast $broadcast, User $admin, string $locale = 'ru', ?CarbonImmutable $now = null): BroadcastDelivery
    {
        $now = ($now ?? CarbonImmutable::now())->utc();
        $chatId = $admin->telegram_user_id;

        if ($chatId === null || $chatId <= 0) {
            throw BroadcastLaunchException::because(BroadcastLaunchException::NO_TELEGRAM);
        }

        if (in_array($broadcast->status, [BroadcastStatus::Sent, BroadcastStatus::Cancelled], true)) {
            throw BroadcastLaunchException::because(BroadcastLaunchException::FINISHED);
        }

        if ($broadcast->isForward()) {
            if ($broadcast->button !== null && BroadcastButton::from($broadcast->button) !== null) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::BUTTON_FORBIDDEN);
            }
            $this->source->verify($broadcast);
        } else {
            if (! $this->messenger->fits($broadcast)) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::TOO_LONG);
            }
            try {
                BroadcastButton::from($broadcast->button);
            } catch (InvalidArgumentException) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::BUTTON_INVALID);
            }
            if ($broadcast->image_file_id === null && ! BroadcastDeliverySender::pictureReadable($broadcast)) {
                throw BroadcastLaunchException::because(BroadcastLaunchException::IMAGE_MISSING);
            }
        }

        $delivery = BroadcastDelivery::query()->create([
            'broadcast_id' => $broadcast->id,
            'learner_id' => null,
            'telegram_group_id' => null,
            'chat_id' => $chatId,
            'is_test' => true,
            'locale' => PollMessenger::locale($locale),
            'status' => BroadcastDeliveryStatus::Sending,
            'claimed_at' => $now,
        ]);

        $this->outbound->consumeGlobal();

        try {
            $sent = $this->sender->transmit($broadcast, $chatId, $delivery->locale);
        } catch (BroadcastLaunchException $e) {
            $delivery->update(['status' => BroadcastDeliveryStatus::Failed, 'error_code' => $e->reason]);

            throw $e;
        } catch (TelegramForbiddenException $e) {
            // The source was just verified by getChat, so a "chat not found" here is the administrator's own chat.
            $delivery->update(['status' => BroadcastDeliveryStatus::Forbidden, 'error_code' => $e->reason]);
            $this->reachability->markUnreachable($chatId, $e->reason, $now);

            return $delivery;
        } catch (TelegramApiException $e) {
            $why = $broadcast->isForward() ? BroadcastSourceChecker::refusal($e) : null;
            if ($why !== null) {
                $delivery->update(['status' => BroadcastDeliveryStatus::Failed, 'error_code' => $why]);

                throw BroadcastLaunchException::because($why);
            }

            $delivery->update($e->isApiResponse()
                ? ['status' => BroadcastDeliveryStatus::Failed, 'error_code' => 'http_'.$e->getCode()]
                : ['status' => BroadcastDeliveryStatus::Unknown, 'error_code' => 'transport']);

            return $delivery;
        }

        $delivery->update(['status' => BroadcastDeliveryStatus::Sent, 'message_id' => $sent->messageId, 'sent_at' => $now, 'error_code' => null]);
        $this->sender->rememberFileId($broadcast, $sent);

        return $delivery;
    }
}
