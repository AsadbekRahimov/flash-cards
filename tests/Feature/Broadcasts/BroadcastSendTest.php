<?php

declare(strict_types=1);

/*
 * docs/41 §4.3-4.5: the broadcast of a launched announcement (`BroadcastDeliverySender`, `SendBroadcastBatchJob`, `broadcasts:sweep`,
 * `broadcasts:prune`) and the test send. Every row is sent at most once; the message of each kind (text, photo with the button,
 * forward); 403 in a private chat and in a group; 429; the stop in the middle of a batch; the halts (picture gone, post deleted,
 * channel vanished - nobody marked unreachable); the deadline; the chains that do not pile up; the statements of a batch; the
 * totals of the status page and the prune. Races on PostgreSQL: BroadcastConcurrencyTest.
 */

use App\Domain\Broadcasts\DTO\BroadcastBatchOutcome;
use App\Domain\Broadcasts\Enums\BroadcastDeliveryStatus;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Exceptions\BroadcastLaunchException;
use App\Domain\Broadcasts\Services\BroadcastDeliverySender;
use App\Domain\Broadcasts\Services\BroadcastLauncher;
use App\Domain\Broadcasts\Services\BroadcastPruner;
use App\Domain\Broadcasts\Services\BroadcastReport;
use App\Domain\Broadcasts\Services\BroadcastSweeper;
use App\Domain\Broadcasts\Services\BroadcastTestSender;
use App\Domain\Telegram\Contracts\TelegramClient;
use App\Domain\Telegram\DTO\ChatInfo;
use App\Domain\Telegram\DTO\ChatMemberInfo;
use App\Domain\Telegram\DTO\PhotoSource;
use App\Domain\Telegram\Exceptions\TelegramApiException;
use App\Domain\Telegram\Services\TelegramMessageRateLimiter;
use App\Jobs\SendBroadcastBatchJob;
use App\Models\AuditLog;
use App\Models\Broadcast;
use App\Models\BroadcastDelivery;
use App\Models\Learner;
use App\Models\TelegramGroup;
use Carbon\CarbonImmutable;
use Illuminate\Bus\UniqueLock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Broadcasts\BroadcastFixtures;
use Tests\Support\FakeTelegramClient;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config([
        'broadcasts.send_per_second' => 0, 'broadcasts.batch_size' => 100, 'broadcasts.workers' => 2, 'telegram.outbound.sync_wait_ms' => 0,
        // A token with the bot's numeric id: the admin check of a channel asks getChatMember for it.
        'telegram.bot_token' => '123456789:AAHtesttesttesttesttesttesttesttest',
    ]);
    $this->tg = new FakeTelegramClient;
    app()->instance(TelegramClient::class, $this->tg);
});

/** @return list<string> statuses of the non-test rows in id order */
function broadcastStatuses(Broadcast $broadcast): array
{
    return BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->orderBy('id')->get()
        ->map(fn (BroadcastDelivery $d): string => $d->status->value)->all();
}

/** @return list<int|string> */
function broadcastChats(FakeTelegramClient $tg): array
{
    return [...array_column($tg->textMessages, 'chat_id'), ...array_column($tg->photoMessages, 'chat_id'), ...array_column($tg->forwards, 'chat_id')];
}

function broadcastBatch(Broadcast $broadcast, ?CarbonImmutable $now = null): BroadcastBatchOutcome
{
    return app(BroadcastDeliverySender::class)->sendBatch($broadcast->id, 60, $now);
}

it('sends every learner and group one text message in its language with the URL button, and finishes through the job chain', function (): void {
    $learners = BroadcastFixtures::learners(3);
    $learners[0]->update(['interface_locale' => 'uz']);
    $groups = BroadcastFixtures::groups(2);
    $groups[0]->update(['meta' => ['locale' => 'uz']]);
    $broadcast = Broadcast::factory()->withButton()->toGroups()->create();
    BroadcastFixtures::tested($broadcast);
    config(['broadcasts.batch_size' => 2]);

    app(BroadcastLauncher::class)->launch($broadcast, BroadcastFixtures::admin(null));

    expect($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent)
        ->and($broadcast->fresh()?->finished_at)->not->toBeNull()
        ->and($this->tg->textMessages)->toHaveCount(5)
        ->and(collect(broadcastChats($this->tg))->sort()->values()->all())
        ->toBe(collect([...collect($learners)->pluck('telegram_user_id'), ...collect($groups)->pluck('chat_id')])->sort()->values()->all())
        ->and(array_unique(broadcastStatuses($broadcast)))->toBe(['sent']);

    $uzLearner = collect($this->tg->textMessages)->firstWhere('chat_id', $learners[0]->telegram_user_id);
    $uzGroup = collect($this->tg->textMessages)->firstWhere('chat_id', $groups[0]->chat_id);
    $ruGroup = collect($this->tg->textMessages)->firstWhere('chat_id', $groups[1]->chat_id);
    expect($uzLearner['text'])->toBe("Yangi iboralar bo'limi ilovada!")
        ->and($uzLearner['markup'])->toBe(['inline_keyboard' => [[['text' => 'Ochish', 'url' => 'https://muhrla.uz/news']]]])
        ->and($uzGroup['text'])->toBe("Yangi iboralar bo'limi ilovada!")
        ->and($ruGroup['text'])->toBe('Новый раздел фраз уже в приложении!')
        ->and($ruGroup['markup'])->toBe(['inline_keyboard' => [[['text' => 'Открыть', 'url' => 'https://muhrla.uz/news']]]]);

    $row = BroadcastDelivery::query()->where('learner_id', $learners[0]->id)->firstOrFail();
    expect($row->message_id)->toBe($uzLearner['message_id'])->and($row->sent_at)->not->toBeNull();
});

it('uploads the picture once on the test send and then sends everyone the photo by its file_id, without a keyboard when there is no button', function (): void {
    Storage::fake('local');
    Storage::disk('local')->put('broadcasts/pic.png', 'png-bytes');
    $broadcast = BroadcastFixtures::broadcast(['image_path' => 'broadcasts/pic.png']);
    BroadcastFixtures::learners(3);

    $test = app(BroadcastTestSender::class)->send($broadcast, BroadcastFixtures::admin(777000111), 'uz');

    expect($test->status)->toBe(BroadcastDeliveryStatus::Sent)
        ->and($test->is_test)->toBeTrue()
        ->and($test->learner_id)->toBeNull()
        ->and($test->telegram_group_id)->toBeNull()
        ->and($test->chat_id)->toBe(777000111)
        ->and($this->tg->photoMessages[0]['kind'])->toBe(PhotoSource::KIND_FILE)
        ->and($this->tg->photoMessages[0]['caption'])->toBe("Yangi iboralar bo'limi ilovada!")
        ->and($this->tg->photoMessages[0]['markup'])->toBeNull()
        ->and($broadcast->fresh()?->image_file_id)->toBe($this->tg->photoMessages[0]['file_id']);

    app(BroadcastLauncher::class)->launch($broadcast->fresh(), BroadcastFixtures::admin(null));

    $sent = array_slice($this->tg->photoMessages, 1);
    expect($sent)->toHaveCount(3)
        ->and(array_unique(array_column($sent, 'kind')))->toBe([PhotoSource::KIND_FILE_ID])
        ->and(array_unique(array_column($sent, 'photo')))->toBe([$broadcast->fresh()?->image_file_id]);
});

it('forwards the channel post to every recipient after the test send verified the channel and the bot admin', function (): void {
    $learners = BroadcastFixtures::learners(2);
    $group = BroadcastFixtures::groups(1)[0];
    $broadcast = Broadcast::factory()->forward()->toGroups()->create();
    $this->tg->chats['@muhrla_news'] = new ChatInfo(-1001234567890, 'channel', 'Muhrla News', 'muhrla_news');
    $this->tg->chatMembersByUser[123456789] = new ChatMemberInfo('administrator', true);

    $test = app(BroadcastTestSender::class)->send($broadcast, BroadcastFixtures::admin(777000111));

    expect($test->status)->toBe(BroadcastDeliveryStatus::Sent)
        ->and($this->tg->chatLookups)->toBe(['@muhrla_news'])
        ->and($this->tg->chatMemberLookups)->toBe([['chat_id' => -1001234567890, 'user_id' => 123456789]])
        ->and($broadcast->fresh()?->source_chat_id)->toBe(-1001234567890)
        ->and($this->tg->forwards[0])->toMatchArray(['chat_id' => 777000111, 'from_chat_id' => -1001234567890, 'message_id' => 123]);

    app(BroadcastLauncher::class)->launch($broadcast->fresh(), BroadcastFixtures::admin(null));

    $forwards = array_slice($this->tg->forwards, 1);
    expect($forwards)->toHaveCount(3)
        ->and(array_unique(array_column($forwards, 'from_chat_id')))->toBe([-1001234567890])
        ->and(collect(array_column($forwards, 'chat_id'))->sort()->values()->all())
        ->toBe(collect([$learners[0]->telegram_user_id, $learners[1]->telegram_user_id, $group->chat_id])->sort()->values()->all())
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent)
        ->and($this->tg->textMessages)->toBe([]);
});

it('refuses the test send of a forward with a clear reason: no channel, not a channel, bot not admin, post deleted, content protected', function (): void {
    $admin = BroadcastFixtures::admin(777000111);
    $sender = app(BroadcastTestSender::class);
    $reasons = [];
    $attempt = function (Broadcast $broadcast) use ($sender, $admin, &$reasons): void {
        try {
            $sender->send($broadcast, $admin);
            $reasons[] = 'sent';
        } catch (BroadcastLaunchException $e) {
            $reasons[] = $e->reason;
        }
    };

    $this->tg->chats['@muhrla_news'] = TelegramApiException::apiError('Bad Request: chat not found', 400);
    $attempt(Broadcast::factory()->forward()->create());

    $this->tg->chats['@muhrla_news'] = new ChatInfo(-100555, 'supergroup', 'A group');
    $attempt(Broadcast::factory()->forward()->create());

    $this->tg->chats['@muhrla_news'] = new ChatInfo(-100777, 'channel', 'News');
    $this->tg->chatMembersByUser[123456789] = new ChatMemberInfo('left', false);
    $attempt(Broadcast::factory()->forward()->create());

    $this->tg->chatMembersByUser[123456789] = TelegramApiException::apiError('Bad Request: chat not found', 400);
    $attempt(Broadcast::factory()->forward()->create());

    $this->tg->chatMembersByUser[123456789] = new ChatMemberInfo('administrator', true);
    $this->tg->failSends = 1;
    $this->tg->failSendsBadRequest = 'message to forward not found';
    $deleted = Broadcast::factory()->forward()->create();
    $attempt($deleted);

    $this->tg->failSends = 1;
    $this->tg->failSendsBadRequest = "message can't be forwarded";
    $attempt(Broadcast::factory()->forward()->create());

    $this->tg->failSends = 0;
    $attempt(Broadcast::factory()->forward()->create());

    expect($reasons)->toBe([
        BroadcastLaunchException::SOURCE_UNAVAILABLE,
        BroadcastLaunchException::SOURCE_NOT_CHANNEL,
        BroadcastLaunchException::NOT_CHANNEL_ADMIN,
        BroadcastLaunchException::NOT_CHANNEL_ADMIN,
        BroadcastLaunchException::SOURCE_MISSING,
        BroadcastLaunchException::SOURCE_PROTECTED,
        'sent',
    ])
        // The refused test leaves a failed row with the reason: no launch is possible on it.
        ->and(BroadcastDelivery::query()->where('broadcast_id', $deleted->id)->sole()->status)->toBe(BroadcastDeliveryStatus::Failed)
        ->and(BroadcastDelivery::query()->where('broadcast_id', $deleted->id)->sole()->error_code)->toBe('source_missing');
    expect(fn () => app(BroadcastLauncher::class)->launch($deleted, $admin))->toThrow(BroadcastLaunchException::class);
});

it('skips the admin check when the token carries no bot id, and the forward itself decides', function (): void {
    config(['telegram.bot_token' => 'no-id-token']);
    Log::spy();

    $test = app(BroadcastTestSender::class)->send(Broadcast::factory()->forward()->create(), BroadcastFixtures::admin(777000111));

    expect($test->status)->toBe(BroadcastDeliveryStatus::Sent)->and($this->tg->chatMemberLookups)->toBe([]);
    Log::shouldHaveReceived('warning')->with('broadcasts.bot_id_unknown', Mockery::any())->once();
});

it('stops a forward whose post was deleted mid-broadcast: the row and the rest skipped, cancelled with the reason, reported once, no loop', function (): void {
    $broadcast = BroadcastFixtures::launched(3, ['kind' => 'forward', 'text' => null, 'source_url' => 'https://t.me/muhrla_news/123', 'source_chat' => '@muhrla_news', 'source_message_id' => 123, 'source_chat_id' => -100777]);
    $this->tg->failSends = 1;
    $this->tg->failSendsBadRequest = 'message to forward not found';
    Exceptions::fake();
    Queue::fake();

    $outcome = broadcastBatch($broadcast);

    expect($outcome->more)->toBeFalse()->and($outcome->skipped)->toBe(1)->and($outcome->sent)->toBe(0)
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Cancelled)
        ->and($broadcast->fresh()?->finished_at)->not->toBeNull()
        ->and(broadcastStatuses($broadcast))->toBe(['skipped', 'skipped', 'skipped'])
        ->and(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->pluck('error_code')->unique()->values()->all())->toBe(['source_missing'])
        ->and($this->tg->forwards)->toBe([])
        ->and(AuditLog::query()->where('action', BroadcastLauncher::AUDIT_CANCELLED)->where('entity_id', $broadcast->id)->sole()->meta)->toBe(['from' => 'sending', 'reason' => 'source_missing']);
    Exceptions::assertReportedCount(1);
    expect(broadcastBatch($broadcast)->more)->toBeFalse()
        ->and(app(BroadcastSweeper::class)->sweep(CarbonImmutable::now()->addMinutes(20))['restarted'])->toBe(0);
    Queue::assertNothingPushed();
});

it('tells a vanished source channel from an unreachable recipient on "chat not found": halts and marks nobody', function (): void {
    $broadcast = BroadcastFixtures::launched(3, ['kind' => 'forward', 'text' => null, 'source_url' => 'https://t.me/muhrla_news/123', 'source_chat' => '@muhrla_news', 'source_message_id' => 123, 'source_chat_id' => -100777]);
    $first = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->orderBy('id')->firstOrFail();
    $this->tg->failSends = 1;
    $this->tg->failSendsForbidden = 'chat_not_found';
    $this->tg->chats['-100777'] = TelegramApiException::apiError('Bad Request: chat not found', 400);
    Exceptions::fake();

    $outcome = broadcastBatch($broadcast);

    expect($outcome->forbidden)->toBe(0)->and($outcome->skipped)->toBe(1)
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Cancelled)
        ->and($first->fresh()?->status)->toBe(BroadcastDeliveryStatus::Skipped)
        ->and($first->fresh()?->error_code)->toBe('source_unavailable')
        ->and(Learner::query()->find($first->learner_id)?->dm_blocked_at)->toBeNull()
        ->and($this->tg->chatLookups)->toBe([-100777]);
    Exceptions::assertReportedCount(1);
});

it('marks the recipient on "chat not found" of a forward when the source channel is still there', function (): void {
    $broadcast = BroadcastFixtures::launched(2, ['kind' => 'forward', 'text' => null, 'source_url' => 'https://t.me/muhrla_news/123', 'source_chat' => '@muhrla_news', 'source_message_id' => 123, 'source_chat_id' => -100778]);
    $row = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->orderBy('id')->firstOrFail();
    $this->tg->failSends = 1;
    $this->tg->failSendsForbidden = 'chat_not_found';

    $outcome = broadcastBatch($broadcast);

    expect($outcome->forbidden)->toBe(1)->and($outcome->sent)->toBe(1)
        ->and($this->tg->chatLookups)->toBe([-100778])
        ->and($row->fresh()?->status)->toBe(BroadcastDeliveryStatus::Forbidden)
        ->and(Learner::query()->find($row->learner_id)?->dm_blocked_reason)->toBe('chat_not_found')
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sending)
        ->and(broadcastBatch($broadcast)->more)->toBeFalse()
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent);
});

it('stops a broadcast whose picture is neither on the disk nor known to Telegram', function (): void {
    Storage::fake('local');
    Storage::disk('local')->put('broadcasts/gone.png', 'png-bytes');
    $broadcast = BroadcastFixtures::launched(2, ['image_path' => 'broadcasts/gone.png']);
    Storage::disk('local')->delete('broadcasts/gone.png');
    Exceptions::fake();

    $outcome = broadcastBatch($broadcast);

    expect($outcome->more)->toBeFalse()
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Cancelled)
        ->and(broadcastStatuses($broadcast))->toBe(['skipped', 'skipped'])
        ->and(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->pluck('error_code')->unique()->values()->all())->toBe(['image_missing'])
        ->and($this->tg->photoMessages)->toBe([]);
    Exceptions::assertReportedCount(1);
});

it('uploads again once when Telegram refuses a stored file_id', function (): void {
    Storage::fake('local');
    Storage::disk('local')->put('broadcasts/pic.png', 'png-bytes');
    $broadcast = BroadcastFixtures::launched(2, ['image_path' => 'broadcasts/pic.png', 'image_file_id' => 'stale-file-id']);
    $this->tg->failSends = 1;
    $this->tg->failSendsBadRequest = 'wrong file identifier/HTTP URL specified';

    broadcastBatch($broadcast);

    expect(array_column($this->tg->photoMessages, 'kind'))->toBe([PhotoSource::KIND_FILE, PhotoSource::KIND_FILE_ID])
        ->and($broadcast->fresh()?->image_file_id)->toBe($this->tg->photoMessages[0]['file_id'])
        ->and(broadcastStatuses($broadcast))->toBe(['sent', 'sent']);
});

it('halts when Telegram refuses the stored file_id and the file is gone too', function (): void {
    Storage::fake('local');
    Storage::disk('local')->put('broadcasts/pic.png', 'png-bytes');
    $gone = BroadcastFixtures::launched(3, ['image_path' => 'broadcasts/pic.png', 'image_file_id' => 'expired-file-id']);
    Storage::disk('local')->delete('broadcasts/pic.png');
    $this->tg->failSends = 1;
    $this->tg->failSendsBadRequest = 'wrong remote file identifier specified: Wrong string length';
    Exceptions::fake();

    $outcome = broadcastBatch($gone);

    expect($outcome->more)->toBeFalse()->and($outcome->skipped)->toBe(1)
        ->and($gone->fresh()?->status)->toBe(BroadcastStatus::Cancelled)
        ->and(broadcastStatuses($gone))->toBe(['skipped', 'skipped', 'skipped']);
    Exceptions::assertReportedCount(1);
});

it('marks a 403 of a learner forbidden and closes the DM; a 403 of a group forbidden and disables the group; goes on', function (): void {
    $broadcast = BroadcastFixtures::launched(2, [], 2);
    $rows = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->orderBy('id')->get();
    $this->tg->failSends = 1;
    $this->tg->failSendsForbidden = 'bot_blocked';
    $sends = 0;
    $this->tg->beforeSend = function (int|string|null $chatId) use (&$sends): void {
        // The third send (the first group) is refused as a kicked bot.
        if (++$sends === 3) {
            $this->tg->failSends = 1;
            $this->tg->failSendsForbidden = 'forbidden';
        }
    };

    $outcome = broadcastBatch($broadcast);

    expect($outcome->forbidden)->toBe(2)->and($outcome->sent)->toBe(2)
        ->and($rows[0]->fresh()?->status)->toBe(BroadcastDeliveryStatus::Forbidden)
        ->and($rows[0]->fresh()?->error_code)->toBe('bot_blocked')
        ->and(Learner::query()->find($rows[0]->learner_id)?->dm_blocked_reason)->toBe('bot_blocked')
        ->and($rows[2]->fresh()?->status)->toBe(BroadcastDeliveryStatus::Forbidden)
        ->and($rows[2]->fresh()?->error_code)->toBe('forbidden')
        ->and(TelegramGroup::query()->find($rows[2]->telegram_group_id)?->status)->toBe('disabled')
        ->and(TelegramGroup::query()->find($rows[3]->telegram_group_id)?->status)->toBe('active');
});

it('puts a 429 back to pending with the rest of the lease and comes back after retry_after, then sends each once', function (): void {
    $broadcast = BroadcastFixtures::launched(2, [], 1);
    $this->tg->failSends = 1;
    $this->tg->failSendsRetryAfter = 7;

    $outcome = broadcastBatch($broadcast);

    expect($outcome->sent)->toBe(0)
        ->and($outcome->released)->toBe(3)
        ->and($outcome->more)->toBeTrue()
        ->and($outcome->delaySeconds)->toBeGreaterThanOrEqual(7)
        ->and(broadcastStatuses($broadcast))->toBe(['pending', 'pending', 'pending'])
        ->and(BroadcastDelivery::query()->where('is_test', false)->whereNotNull('claimed_at')->count())->toBe(0);

    broadcastBatch($broadcast);
    broadcastBatch($broadcast);

    expect($this->tg->textMessages)->toHaveCount(3)
        ->and(count(array_unique(broadcastChats($this->tg))))->toBe(3)
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent);
});

it('marks another definite refusal failed (a muted bot in a group) and reports it, without disabling the group', function (): void {
    Exceptions::fake();
    $broadcast = BroadcastFixtures::launched(0, ['to_learners' => false], 2);
    $this->tg->failSends = 1;
    $this->tg->failSendsBadRequest = 'have no rights to send a message';

    $outcome = broadcastBatch($broadcast);

    expect($outcome->failed)->toBe(1)->and($outcome->sent)->toBe(1)
        ->and(BroadcastDelivery::query()->where('status', 'failed')->value('error_code'))->toBe('http_400')
        ->and(TelegramGroup::query()->where('status', 'active')->count())->toBe(2);
    Exceptions::assertReported(TelegramApiException::class);
});

it('marks a timeout unknown, releases the rest and throws; the retry never sends that row again', function (): void {
    $broadcast = BroadcastFixtures::launched(3);
    $this->tg->failSends = 1;
    $this->tg->failSendsAsTransport = true;
    Log::spy();

    expect(fn () => broadcastBatch($broadcast))->toThrow(TelegramApiException::class);

    Log::shouldHaveReceived('warning')->with('broadcasts.transport_failed', Mockery::on(
        fn (array $c): bool => $c['broadcast_id'] === $broadcast->id && $c['unknown'] === 1 && $c['released'] === 2 && $c['sent'] === 0,
    ))->once();
    expect(broadcastStatuses($broadcast))->toBe(['unknown', 'pending', 'pending']);

    broadcastBatch($broadcast);
    broadcastBatch($broadcast);

    expect($this->tg->textMessages)->toHaveCount(2)->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent);
});

it('stops in the middle of a batch: the message on its way goes out, nothing after it', function (): void {
    $broadcast = BroadcastFixtures::launched(5);
    $sends = 0;
    $this->tg->beforeSend = function () use (&$sends, $broadcast): void {
        if (++$sends === 2) {
            app(BroadcastLauncher::class)->cancel(Broadcast::query()->findOrFail($broadcast->id), BroadcastFixtures::admin(null));
        }
    };

    $outcome = broadcastBatch($broadcast);

    expect($outcome->sent)->toBe(2)
        ->and($outcome->more)->toBeFalse()
        ->and($this->tg->textMessages)->toHaveCount(2)
        ->and(broadcastStatuses($broadcast))->toBe(['sent', 'sent', 'skipped', 'skipped', 'skipped'])
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Cancelled);

    expect(broadcastBatch($broadcast)->sent)->toBe(0)->and($this->tg->textMessages)->toHaveCount(2);
});

it('skips a learner who became unreachable and a group that lost the bot after the launch, without a send', function (): void {
    $broadcast = BroadcastFixtures::launched(2, [], 3);
    $rows = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->orderBy('id')->get();
    Learner::query()->whereKey($rows[0]->learner_id)->update(['dm_blocked_at' => now(), 'dm_blocked_reason' => 'bot_blocked']);
    TelegramGroup::query()->whereKey($rows[2]->telegram_group_id)->update(['status' => 'disabled']);
    TelegramGroup::query()->whereKey($rows[3]->telegram_group_id)->update(['bot_status' => 'kicked']);

    $outcome = broadcastBatch($broadcast);

    expect($outcome->skipped)->toBe(3)->and($outcome->sent)->toBe(2)
        ->and($rows[0]->fresh()?->error_code)->toBe('unreachable')
        ->and($rows[2]->fresh()?->error_code)->toBe('unreachable')
        ->and($rows[3]->fresh()?->status)->toBe(BroadcastDeliveryStatus::Skipped)
        ->and($this->tg->textMessages)->toHaveCount(2);
});

it('keeps two workers apart by the lease: a second batch during the first takes other rows, each recipient gets one message', function (): void {
    config(['broadcasts.batch_size' => 3]);
    $broadcast = BroadcastFixtures::launched(6);
    $inner = null;
    $this->tg->beforeSend = function () use (&$inner, $broadcast): void {
        if ($inner === null) {
            $inner = false;
            $inner = broadcastBatch($broadcast);
        }
    };

    $outer = broadcastBatch($broadcast);

    expect($outer->sent)->toBe(3)->and($inner->sent)->toBe(3)
        ->and(count(array_unique(broadcastChats($this->tg))))->toBe(6);
});

it('takes back the rows of a lease that ran out (a crashed worker) and leaves a live lease alone', function (): void {
    config(['broadcasts.lease_seconds' => 300]);
    $second = BroadcastFixtures::launched(2);
    $now = CarbonImmutable::now()->utc()->startOfSecond();
    $rows = BroadcastDelivery::query()->where('broadcast_id', $second->id)->where('is_test', false)->orderBy('id')->get();
    $rows[0]->update(['claimed_at' => $now->subSeconds(301)]);
    $rows[1]->update(['claimed_at' => $now->subSeconds(10)]);

    $outcome = broadcastBatch($second, $now);

    expect($outcome->sent)->toBe(1)
        ->and($rows[0]->fresh()?->status)->toBe(BroadcastDeliveryStatus::Sent)
        ->and($rows[1]->fresh()?->status)->toBe(BroadcastDeliveryStatus::Pending);
});

it('leaves a row whose worker died after the step to sending to the sweep: unknown, never sent again, the broadcast finished', function (): void {
    $broadcast = BroadcastFixtures::launched(2);
    $this->tg->beforeSend = function (): void {
        throw new RuntimeException('worker killed');
    };

    expect(fn () => broadcastBatch($broadcast))->toThrow(RuntimeException::class, 'worker killed');
    $this->tg->beforeSend = null;
    $stuck = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('status', 'sending')->firstOrFail();

    broadcastBatch($broadcast, CarbonImmutable::now()->addMinutes(6));
    expect($this->tg->textMessages)->toHaveCount(1)->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sending);

    expect(app(BroadcastSweeper::class)->sweep(CarbonImmutable::now()->addMinutes(10))['unknown'])->toBe(0);
    $out = app(BroadcastSweeper::class)->sweep(CarbonImmutable::now()->addMinutes(16));

    expect($out['unknown'])->toBe(1)->and($out['finished'])->toBe(1)
        ->and($stuck->fresh()?->status)->toBe(BroadcastDeliveryStatus::Unknown)
        ->and($stuck->fresh()?->error_code)->toBe('stuck')
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent);

    broadcastBatch($broadcast);
    expect($this->tg->textMessages)->toHaveCount(1);
});

it('restarts the chains of a stalled broadcast, leaves a live one alone, and adds none while the chains wait between batches', function (): void {
    $broadcast = BroadcastFixtures::launched(2, ['launched_at' => now()]);
    Queue::fake();

    expect(app(BroadcastSweeper::class)->sweep()['restarted'])->toBe(1);
    Queue::assertPushed(SendBroadcastBatchJob::class, 2);
    BroadcastFixtures::forgetChains($broadcast->id);

    BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->limit(1)->update(['claimed_at' => now()]);
    Queue::fake();
    expect(app(BroadcastSweeper::class)->sweep()['restarted'])->toBe(0);
    Queue::assertNothingPushed();
});

it('adds no chain while the chains wait between batches, and restarts only the slot whose chain died', function (): void {
    // One chain refused with a 429 (successor in 30 s), one without a slot (1-5 s); every sweep for an hour adds nothing.
    config(['broadcasts.batch_size' => 1, 'broadcasts.workers' => 2]);
    $waiting = BroadcastFixtures::launched(6, ['launched_at' => now()]);
    $notAfter = SendBroadcastBatchJob::deadline(CarbonImmutable::instance($waiting->launched_at))->getTimestamp();
    Queue::fake();
    $this->tg->failSends = 1;
    $this->tg->failSendsRetryAfter = 30;
    (new SendBroadcastBatchJob($waiting->id, $notAfter, 0))->handle(app(BroadcastDeliverySender::class));
    Cache::put(TelegramMessageRateLimiter::CONTENDED_KEY, 1, 2);
    (new SendBroadcastBatchJob($waiting->id, $notAfter, 1))->handle(app(BroadcastDeliverySender::class));
    Cache::forget(TelegramMessageRateLimiter::CONTENDED_KEY);

    Queue::assertPushed(SendBroadcastBatchJob::class, 2);
    Queue::assertPushed(SendBroadcastBatchJob::class, fn (SendBroadcastBatchJob $job): bool => $job->slot === 0 && $job->delay >= 30);
    Queue::assertPushed(SendBroadcastBatchJob::class, fn (SendBroadcastBatchJob $job): bool => $job->slot === 1 && $job->delay >= 1);
    foreach ([6, 11, 16, 31, 59] as $minutes) {
        expect(app(BroadcastSweeper::class)->sweep(CarbonImmutable::now()->addMinutes($minutes))['restarted'])->toBe(0);
    }
    Queue::assertPushed(SendBroadcastBatchJob::class, 2);

    // One slot's job was picked up and its worker died: only that slot comes back.
    Cache::lock(UniqueLock::getKey(new SendBroadcastBatchJob($waiting->id, 0, 1)))->forceRelease();
    expect(app(BroadcastSweeper::class)->sweep(CarbonImmutable::now()->addMinutes(66))['restarted'])->toBe(1);
    Queue::assertPushed(SendBroadcastBatchJob::class, 3);
});

it('frees the slot when a worker picks the job up, so the chain runs to the end on the sync queue', function (): void {
    config(['broadcasts.batch_size' => 1, 'broadcasts.workers' => 1]);
    $broadcast = BroadcastFixtures::launched(3, ['launched_at' => now()]);

    expect(app(BroadcastLauncher::class)->startWorkers($broadcast->id, CarbonImmutable::instance($broadcast->launched_at)))->toBe(1)
        ->and(broadcastChats($this->tg))->toHaveCount(3)
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent)
        ->and(SendBroadcastBatchJob::enqueue($broadcast->id, now()->addDay()->getTimestamp(), 0))->toBeTrue();
});

it('ends the broadcast at its deadline: nothing sent after it, the rest skipped, the broadcast sent', function (): void {
    $broadcast = BroadcastFixtures::launched(2);
    $later = CarbonImmutable::now()->addHours(25);

    expect(broadcastBatch($broadcast, $later)->sent)->toBe(0);
    $out = app(BroadcastSweeper::class)->sweep($later);

    expect($out['expired'])->toBe(2)
        ->and(broadcastStatuses($broadcast))->toBe(['skipped', 'skipped'])
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent)
        ->and($this->tg->textMessages)->toHaveCount(0);
});

it('skips rows of a stopped broadcast that an insert range committed after the stop', function (): void {
    $broadcast = BroadcastFixtures::launched(2);
    app(BroadcastLauncher::class)->cancel($broadcast, BroadcastFixtures::admin(null));
    BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->update(['status' => 'pending', 'error_code' => null]);

    expect(app(BroadcastSweeper::class)->sweep()['skipped'])->toBe(2);
});

it('does not finish a broadcast while a row is still sending or its insert is unfinished; a test row does not hold it', function (): void {
    $broadcast = BroadcastFixtures::launched(1);
    $row = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->firstOrFail();
    $row->update(['status' => BroadcastDeliveryStatus::Sending, 'claimed_at' => now()]);
    $sender = app(BroadcastDeliverySender::class);

    expect($sender->finishIfDone($broadcast->id))->toBeFalse();
    $row->update(['status' => BroadcastDeliveryStatus::Sent]);
    $broadcast->forceFill(['recipient_count' => null])->save();
    expect($sender->finishIfDone($broadcast->id))->toBeFalse();
    $broadcast->forceFill(['recipient_count' => 1])->save();
    BroadcastDelivery::factory()->test()->create(['broadcast_id' => $broadcast->id, 'status' => BroadcastDeliveryStatus::Sending]);
    expect($sender->finishIfDone($broadcast->id))->toBeTrue()
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent)
        ->and($broadcast->fresh()?->finished_at)->not->toBeNull();
});

it('keeps a batch within 2 statements per message plus a few per batch', function (): void {
    $broadcast = BroadcastFixtures::launched(8, [], 2);
    $statements = 0;
    DB::listen(function () use (&$statements): void {
        $statements++;
    });

    broadcastBatch($broadcast);
    $first = $statements;
    $statements = 0;
    broadcastBatch($broadcast);

    // broadcast, lease + (step to sending, result) × 10
    expect($first)->toBe(2 + 2 * 10)
        // broadcast, empty lease, finish
        ->and($statements)->toBe(3)
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent);
});

it('queues the successor of a batch while there may be work left, and none at the end', function (): void {
    config(['broadcasts.batch_size' => 2]);
    $broadcast = BroadcastFixtures::launched(3);
    Queue::fake();

    (new SendBroadcastBatchJob($broadcast->id, now()->addDay()->getTimestamp()))->handle(app(BroadcastDeliverySender::class));
    Queue::assertPushed(SendBroadcastBatchJob::class, 1);

    Queue::fake();
    (new SendBroadcastBatchJob($broadcast->id, now()->addDay()->getTimestamp()))->handle(app(BroadcastDeliverySender::class));
    (new SendBroadcastBatchJob($broadcast->id, now()->addDay()->getTimestamp()))->handle(app(BroadcastDeliverySender::class));
    Queue::assertPushed(SendBroadcastBatchJob::class, 1);
    expect($broadcast->fresh()?->status)->toBe(BroadcastStatus::Sent);
});

it('stops a batch without a slot of the bulk budget and hands the lease back', function (): void {
    $broadcast = BroadcastFixtures::launched(2);
    Cache::put(TelegramMessageRateLimiter::CONTENDED_KEY, 1, 2);

    $outcome = broadcastBatch($broadcast);

    expect($outcome->sent)->toBe(0)->and($outcome->released)->toBe(2)->and($outcome->more)->toBeTrue()
        ->and($outcome->delaySeconds)->toBeGreaterThanOrEqual(1)
        ->and(BroadcastDelivery::query()->where('is_test', false)->whereNotNull('claimed_at')->count())->toBe(0);
});

it('shares the bulk ceiling of the bot with a poll broadcast: both together stay under it', function (): void {
    $limiter = new TelegramMessageRateLimiter(20, 60, 25);
    $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00:00.100'));

    $polls = 0;
    $broadcasts = 0;
    for ($i = 0; $i < 20; $i++) {
        if ($limiter->reserveGlobalBelow((int) config('polls.send_per_second', 15))) {
            $polls++;
        }
        if ($limiter->reserveGlobalBelow(15)) {
            $broadcasts++;
        }
    }

    expect($polls + $broadcasts)->toBe(15)->and($polls)->toBeGreaterThan(0)->and($broadcasts)->toBeGreaterThan(0);
    $others = 0;
    while ($limiter->reserveGlobal()) {
        $others++;
    }
    expect($others)->toBe(10);
});

it('refuses a test send without a linked Telegram, for a finished broadcast, for a text that does not fit; records a refusal on the row', function (): void {
    $broadcast = BroadcastFixtures::broadcast();
    $sender = app(BroadcastTestSender::class);

    expect(fn () => $sender->send($broadcast, BroadcastFixtures::admin(null)))->toThrow(BroadcastLaunchException::class);
    try {
        $sender->send(BroadcastFixtures::broadcast(['status' => BroadcastStatus::Sent]), BroadcastFixtures::admin(1234));
    } catch (BroadcastLaunchException $e) {
        expect($e->reason)->toBe(BroadcastLaunchException::FINISHED);
    }
    try {
        $sender->send(BroadcastFixtures::broadcast(['text' => ['ru' => '', 'uz' => 'x']]), BroadcastFixtures::admin(1235));
    } catch (BroadcastLaunchException $e) {
        expect($e->reason)->toBe(BroadcastLaunchException::TOO_LONG);
    }

    $this->tg->failSends = 1;
    $this->tg->failSendsForbidden = 'not_started';
    $refused = $sender->send($broadcast, BroadcastFixtures::admin(4321));
    expect($refused->status)->toBe(BroadcastDeliveryStatus::Forbidden)->and($refused->error_code)->toBe('not_started');

    $this->tg->failSends = 1;
    $this->tg->failSendsForbidden = null;
    $this->tg->failSendsAsTransport = true;
    expect($sender->send($broadcast, BroadcastFixtures::admin(4322))->status)->toBe(BroadcastDeliveryStatus::Unknown);

    expect(fn () => app(BroadcastLauncher::class)->launch($broadcast, BroadcastFixtures::admin(null)))->toThrow(BroadcastLaunchException::class);
});

it('reports the totals by learners and groups in one statement, and keeps them after the prune', function (): void {
    $broadcast = BroadcastFixtures::launched(3, [], 2);
    $rows = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->orderBy('id')->get();
    $rows[0]->update(['status' => 'sent']);
    $rows[1]->update(['status' => 'forbidden', 'error_code' => 'bot_blocked']);
    $rows[3]->update(['status' => 'sent']);
    $rows[4]->update(['status' => 'failed', 'error_code' => 'http_400']);

    $statements = 0;
    DB::listen(function () use (&$statements): void {
        $statements++;
    });
    $totals = app(BroadcastReport::class)->totals($broadcast);

    expect($statements)->toBe(1)
        ->and($totals['learners']['recipients'])->toBe(3)
        ->and($totals['learners']['statuses'])->toMatchArray(['sent' => 1, 'forbidden' => 1, 'pending' => 1, 'failed' => 0])
        ->and($totals['groups']['recipients'])->toBe(2)
        ->and($totals['groups']['statuses'])->toMatchArray(['sent' => 1, 'failed' => 1, 'pending' => 0]);

    // Finished 200 days ago: the prune writes the snapshot, deletes the rows, and the report reads the snapshot.
    DB::table('broadcast_deliveries')->where('broadcast_id', $broadcast->id)->where('status', 'pending')->update(['status' => 'skipped']);
    $broadcast->forceFill(['status' => BroadcastStatus::Sent, 'finished_at' => now()->subDays(200)])->save();
    $fresh = BroadcastFixtures::launched(1);
    $fresh->forceFill(['status' => BroadcastStatus::Sent, 'finished_at' => now()->subDays(10)])->save();

    $out = app(BroadcastPruner::class)->prune();

    // The old broadcast: 5 rows + its test row. The fresh one (all 4 learners + its test row) is kept.
    expect($out)->toBe(['broadcasts' => 1, 'deliveries' => 6])
        ->and(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->count())->toBe(0)
        ->and(BroadcastDelivery::query()->where('broadcast_id', $fresh->id)->count())->toBe(5)
        ->and($broadcast->fresh()?->totals['learners']['statuses']['sent'])->toBe(1)
        ->and($broadcast->fresh()?->totals['groups']['recipients'])->toBe(2)
        ->and(app(BroadcastReport::class)->totals($broadcast->fresh())['learners']['statuses']['skipped'])->toBe(1)
        ->and(app(BroadcastPruner::class)->prune())->toBe(['broadcasts' => 0, 'deliveries' => 0]);
});

it('deletes orphaned pictures older than a day and keeps the referenced and the fresh ones', function (): void {
    Storage::fake('local');
    $disk = Storage::disk('local');
    $disk->put('broadcasts/used.png', 'a');
    $disk->put('broadcasts/orphan.png', 'b');
    $disk->put('broadcasts/fresh.png', 'c');
    $old = now()->subHours(30)->getTimestamp();
    touch($disk->path('broadcasts/used.png'), $old);
    touch($disk->path('broadcasts/orphan.png'), $old);
    BroadcastFixtures::broadcast(['image_path' => 'broadcasts/used.png']);

    expect(app(BroadcastPruner::class)->pruneOrphanImages())->toBe(1)
        ->and($disk->exists('broadcasts/used.png'))->toBeTrue()
        ->and($disk->exists('broadcasts/orphan.png'))->toBeFalse()
        ->and($disk->exists('broadcasts/fresh.png'))->toBeTrue();
});

it('goes on past a row purged with its learner in the middle of a batch', function (): void {
    $broadcast = BroadcastFixtures::launched(3);
    $rows = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->orderBy('id')->get();
    $this->tg->beforeSend = function () use ($rows): void {
        if (Learner::withTrashed()->whereKey($rows[1]->learner_id)->exists()) {
            Learner::withTrashed()->findOrFail($rows[1]->learner_id)->forceDelete();
        }
    };

    $outcome = broadcastBatch($broadcast);

    expect($outcome->sent)->toBe(2)
        ->and($rows[2]->fresh()?->status)->toBe(BroadcastDeliveryStatus::Sent)
        ->and(BroadcastDelivery::query()->find($rows[1]->id))->toBeNull();
});
