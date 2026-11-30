<?php

declare(strict_types=1);

/*
 * docs/41 §4.2: the recipients of an announcement - the learners of the audience (the same `PollAudienceQuery` as the polls) and
 * the eligible groups (`BroadcastGroupQuery`: active, the bot not left / kicked) - and the transitions of `BroadcastLauncher`:
 * launch (preconditions per kind, snapshot, the inserts by ranges, idempotent), stop, the resume of an unfinished insert, the
 * language of each row. The parallel launches on PostgreSQL are in BroadcastConcurrencyTest.
 */

use App\Domain\Broadcasts\Enums\BroadcastDeliveryStatus;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Exceptions\BroadcastLaunchException;
use App\Domain\Broadcasts\Services\BroadcastEditor;
use App\Domain\Broadcasts\Services\BroadcastGroupQuery;
use App\Domain\Broadcasts\Services\BroadcastLauncher;
use App\Domain\Broadcasts\Services\BroadcastSweeper;
use App\Jobs\SendBroadcastBatchJob;
use App\Models\AuditLog;
use App\Models\Broadcast;
use App\Models\BroadcastDelivery;
use App\Models\Learner;
use App\Models\Subscription;
use App\Models\TelegramGroup;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Broadcasts\BroadcastFixtures;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['broadcasts.send_per_second' => 0, 'broadcasts.insert_chunk' => 100]);
});

/** @return list<int> */
function broadcastLearnerIds(int $broadcastId): array
{
    return BroadcastDelivery::query()->where('broadcast_id', $broadcastId)->whereNotNull('learner_id')->orderBy('learner_id')->pluck('learner_id')
        ->map(fn ($id): int => (int) $id)->all();
}

/** @return list<int> */
function broadcastGroupIds(int $broadcastId): array
{
    return BroadcastDelivery::query()->where('broadcast_id', $broadcastId)->whereNotNull('telegram_group_id')->orderBy('telegram_group_id')->pluck('telegram_group_id')
        ->map(fn ($id): int => (int) $id)->all();
}

function launchBroadcast(Broadcast $broadcast): bool
{
    return app(BroadcastLauncher::class)->launch($broadcast, BroadcastFixtures::admin(null));
}

it('launches once: a draft with a sent test goes sending, the learners and the groups inserted, the chains started, the audience frozen', function (): void {
    Queue::fake();
    config(['broadcasts.workers' => 2]);
    $learners = BroadcastFixtures::learners(5, ['interface_locale' => 'uz']);
    $groups = BroadcastFixtures::groups(2);
    $groups[1]->update(['meta' => ['locale' => 'uz']]);
    $broadcast = BroadcastFixtures::broadcast(['to_groups' => true, 'audience' => ['plan' => 'pro', 'locales' => ['uz']]]);
    Subscription::factory()->create(['subscriber_id' => $learners[0]->id]);
    Subscription::factory()->create(['subscriber_id' => $learners[1]->id]);
    BroadcastFixtures::tested($broadcast);
    $admin = BroadcastFixtures::admin(null);
    // Relative to the clock (the launch takes only learners created by `launched_at`): a fixed date would age out of the audience.
    $now = CarbonImmutable::now()->utc()->startOfSecond()->addSecond();

    expect(app(BroadcastLauncher::class)->launch($broadcast, $admin, $now))->toBeTrue()
        ->and(app(BroadcastLauncher::class)->launch($broadcast, $admin, $now))->toBeFalse();

    $broadcast->refresh();
    expect($broadcast->status)->toBe(BroadcastStatus::Sending)
        ->and($broadcast->launched_at?->toIso8601String())->toBe($now->toIso8601String())
        ->and($broadcast->launched_by_user_id)->toBe($admin->id)
        ->and($broadcast->recipient_count)->toBe(4)
        ->and(ksorted($broadcast->audience))->toBe(['course_ids' => [], 'locales' => ['uz'], 'onboarded_only' => true, 'plan' => 'pro', 'region_codes' => []])
        ->and(broadcastLearnerIds($broadcast->id))->toBe([$learners[0]->id, $learners[1]->id])
        ->and(broadcastGroupIds($broadcast->id))->toBe([$groups[0]->id, $groups[1]->id]);

    $rows = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->orderBy('id')->get();
    expect($rows->pluck('status')->unique()->all())->toBe([BroadcastDeliveryStatus::Pending])
        ->and($rows->pluck('locale')->all())->toBe(['uz', 'uz', 'ru', 'uz'])
        ->and($rows->pluck('chat_id')->all())->toBe([$learners[0]->telegram_user_id, $learners[1]->telegram_user_id, $groups[0]->chat_id, $groups[1]->chat_id]);

    Queue::assertPushed(SendBroadcastBatchJob::class, 2);
    Queue::assertPushed(SendBroadcastBatchJob::class, fn (SendBroadcastBatchJob $job): bool => $job->broadcastId === $broadcast->id && $job->slot === 0 && $job->queue === 'low');
    Queue::assertPushed(SendBroadcastBatchJob::class, fn (SendBroadcastBatchJob $job): bool => $job->slot === 1);

    $audit = AuditLog::query()->where('action', BroadcastLauncher::AUDIT_LAUNCHED)->where('entity_id', $broadcast->id)->sole();
    expect($audit->user_id)->toBe($admin->id)
        ->and($audit->meta['kind'])->toBe('message')
        ->and($audit->meta['to_groups'])->toBeTrue()
        ->and($audit->meta['audience']['plan'])->toBe('pro');
});

it('counts and inserts the same groups: active ones whose bot was not removed, never pending or disabled ones', function (): void {
    Queue::fake();
    $active = TelegramGroup::factory()->create();
    $oldRow = TelegramGroup::factory()->create(['bot_status' => null]);
    $admin = TelegramGroup::factory()->create(['bot_status' => 'administrator']);
    TelegramGroup::factory()->pending()->create();
    TelegramGroup::factory()->create(['status' => 'disabled']);
    TelegramGroup::factory()->create(['bot_status' => 'kicked']);
    TelegramGroup::factory()->create(['bot_status' => 'left']);
    BroadcastFixtures::learners(1);

    $statements = 0;
    DB::listen(function () use (&$statements): void {
        $statements++;
    });
    expect(app(BroadcastGroupQuery::class)->count())->toBe(3)->and($statements)->toBe(1);

    $groupsOnly = BroadcastFixtures::broadcast(['to_learners' => false, 'to_groups' => true]);
    BroadcastFixtures::tested($groupsOnly);
    expect(launchBroadcast($groupsOnly))->toBeTrue()
        ->and(broadcastGroupIds($groupsOnly->id))->toBe([$active->id, $oldRow->id, $admin->id])
        ->and(broadcastLearnerIds($groupsOnly->id))->toBe([])
        ->and($groupsOnly->fresh()?->recipient_count)->toBe(3);

    $learnersOnly = BroadcastFixtures::broadcast();
    BroadcastFixtures::tested($learnersOnly);
    expect(launchBroadcast($learnersOnly))->toBeTrue()
        ->and(broadcastGroupIds($learnersOnly->id))->toBe([])
        ->and(count(broadcastLearnerIds($learnersOnly->id)))->toBe(1);
});

it('takes the group language from meta.locale and falls back to the platform default', function (): void {
    Queue::fake();
    $uz = TelegramGroup::factory()->create(['meta' => ['locale' => 'uz']]);
    $none = TelegramGroup::factory()->create(['meta' => []]);
    $odd = TelegramGroup::factory()->create(['meta' => ['locale' => 'fr']]);
    $broadcast = BroadcastFixtures::broadcast(['to_learners' => false, 'to_groups' => true]);
    BroadcastFixtures::tested($broadcast);

    launchBroadcast($broadcast);

    $locales = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->whereNotNull('telegram_group_id')
        ->get()->mapWithKeys(fn (BroadcastDelivery $d): array => [$d->telegram_group_id => $d->locale])->all();
    expect($locales)->toBe([$uz->id => 'uz', $none->id => 'ru', $odd->id => 'ru']);
});

it('inserts the learners by ranges with the same filters as the polls and skips who registered after the launch', function (): void {
    Queue::fake();
    config(['broadcasts.insert_chunk' => 100]);
    $kept = BroadcastFixtures::learners(3);
    Learner::factory()->onboarded()->create(['dm_blocked_at' => now(), 'dm_blocked_reason' => 'bot_blocked']);
    Learner::factory()->onboarded()->create(['blocked_at' => now()]);
    Learner::factory()->create(['onboarding_state' => 'new']);
    $later = Learner::factory()->onboarded()->create(['created_at' => now()->addMinute()]);
    $broadcast = BroadcastFixtures::broadcast();
    BroadcastFixtures::tested($broadcast);
    $admin = BroadcastFixtures::admin(null);

    $statements = 0;
    DB::listen(function () use (&$statements): void {
        $statements++;
    });
    expect(app(BroadcastLauncher::class)->launch($broadcast, $admin, CarbonImmutable::now()))->toBeTrue();
    $launchStatements = $statements;

    $ids = array_map(fn (Learner $l): int => $l->id, $kept);
    sort($ids);
    expect(broadcastLearnerIds($broadcast->id))->toBe($ids)
        ->and(in_array($later->id, broadcastLearnerIds($broadcast->id), true))->toBeFalse()
        // The lock, the test check, the transition, the audit; the bounds + one range (lock, select, insert); the count, the mark;
        // the refresh. The chains are 2 jobs on the queue, no statement.
        ->and($launchStatements)->toBe(11);
});

it('refuses to launch what cannot go out, and writes nothing', function (): void {
    Queue::fake();
    BroadcastFixtures::learners(1);
    $launcher = app(BroadcastLauncher::class);
    $reasons = [];
    $refuse = function (Broadcast $broadcast) use ($launcher, &$reasons): void {
        try {
            $launcher->launch($broadcast, BroadcastFixtures::admin(null));
            $reasons[] = 'launched';
        } catch (BroadcastLaunchException $e) {
            $reasons[] = $e->reason;
        }
        expect($broadcast->fresh()?->status->value)->toBe(BroadcastStatus::Draft->value, 'after: '.implode(', ', $reasons));
    };

    $untested = BroadcastFixtures::broadcast();
    $refuse($untested);

    $nobody = BroadcastFixtures::broadcast();
    BroadcastFixtures::tested($nobody);
    if (DB::getDriverName() === 'pgsql') {
        // The CHECK of PostgreSQL stops the row itself; the launcher's own check is exercised on sqlite.
        expect(fn () => DB::transaction(fn () => DB::table('broadcasts')->where('id', $nobody->id)->update(['to_learners' => false, 'to_groups' => false])))
            ->toThrow(QueryException::class);
        $reasons[] = BroadcastLaunchException::NO_RECIPIENTS;
    } else {
        DB::table('broadcasts')->where('id', $nobody->id)->update(['to_learners' => false, 'to_groups' => false]);
        $refuse($nobody->fresh());
    }

    $empty = BroadcastFixtures::broadcast(['text' => ['ru' => 'Текст', 'uz' => '']]);
    BroadcastFixtures::tested($empty);
    $refuse($empty);

    Storage::fake('local');
    Storage::disk('local')->put('broadcasts/pic.png', 'png');
    $long = BroadcastFixtures::broadcast(['text' => ['ru' => str_repeat('а', 1025), 'uz' => 'ok'], 'image_path' => 'broadcasts/pic.png']);
    BroadcastFixtures::tested($long);
    $refuse($long);

    $halfButton = BroadcastFixtures::broadcast(['button' => ['label' => ['ru' => 'Открыть', 'uz' => ''], 'url' => 'https://muhrla.uz']]);
    BroadcastFixtures::tested($halfButton);
    $refuse($halfButton);

    $badUrl = BroadcastFixtures::broadcast(['button' => ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'javascript:alert(1)']]);
    BroadcastFixtures::tested($badUrl);
    $refuse($badUrl);

    $noFile = BroadcastFixtures::broadcast(['image_path' => 'broadcasts/missing.png']);
    BroadcastFixtures::tested($noFile);
    $refuse($noFile);

    $badLink = Broadcast::factory()->forward()->create(['source_chat' => null, 'source_message_id' => null, 'source_url' => 'https://t.me/muhrla_news']);
    BroadcastFixtures::tested($badLink);
    $refuse($badLink);

    $forwardWithButton = Broadcast::factory()->forward()->withButton()->create();
    BroadcastFixtures::tested($forwardWithButton);
    $refuse($forwardWithButton);

    expect($reasons)->toBe([
        BroadcastLaunchException::UNTESTED,
        BroadcastLaunchException::NO_RECIPIENTS,
        BroadcastLaunchException::TOO_LONG,
        BroadcastLaunchException::TOO_LONG,
        BroadcastLaunchException::BUTTON_INVALID,
        BroadcastLaunchException::BUTTON_INVALID,
        BroadcastLaunchException::IMAGE_MISSING,
        BroadcastLaunchException::SOURCE_INVALID,
        BroadcastLaunchException::BUTTON_FORBIDDEN,
    ])->and(BroadcastDelivery::query()->where('is_test', false)->count())->toBe(0);
    Queue::assertNothingPushed();
});

it('launches a forward with a stored source and a long plain text without a picture', function (): void {
    Queue::fake();
    BroadcastFixtures::learners(2);
    $forward = Broadcast::factory()->forward()->create();
    BroadcastFixtures::tested($forward);
    $long = BroadcastFixtures::broadcast(['text' => ['ru' => str_repeat('а', 4000), 'uz' => str_repeat('b', 4096)]]);
    BroadcastFixtures::tested($long);

    expect(launchBroadcast($forward))->toBeTrue()
        ->and(launchBroadcast($long))->toBeTrue()
        ->and($forward->fresh()?->recipient_count)->toBe(2)
        ->and($long->fresh()?->recipient_count)->toBe(2);
});

it('stops a launched broadcast once: pending rows skipped, finished_at set, the audit written', function (): void {
    $broadcast = BroadcastFixtures::launched(3, [], 2);
    BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->orderBy('id')->limit(1)->update(['status' => 'sent']);
    $admin = BroadcastFixtures::admin(null);

    expect(app(BroadcastLauncher::class)->cancel($broadcast, $admin))->toBeTrue()
        ->and(app(BroadcastLauncher::class)->cancel($broadcast, $admin))->toBeFalse()
        ->and($broadcast->fresh()?->status)->toBe(BroadcastStatus::Cancelled)
        ->and($broadcast->fresh()?->finished_at)->not->toBeNull()
        ->and(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('status', 'skipped')->where('error_code', 'cancelled')->count())->toBe(4)
        ->and(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('status', 'sent')->count())->toBe(2)
        ->and(AuditLog::query()->where('action', BroadcastLauncher::AUDIT_CANCELLED)->where('entity_id', $broadcast->id)->sole()->meta)->toBe(['from' => 'sending']);

    // A draft can be stopped too; a stopped one cannot be launched.
    $draft = BroadcastFixtures::broadcast();
    expect(app(BroadcastLauncher::class)->cancel($draft, $admin))->toBeTrue()
        ->and(launchBroadcast($draft))->toBeFalse();
});

it('resumes an unfinished insert from the sweep without duplicating a row, and only after the grace period', function (): void {
    Queue::fake();
    $learners = BroadcastFixtures::learners(4, ['created_at' => now()->subMinutes(20)]);
    BroadcastFixtures::groups(1);
    $broadcast = BroadcastFixtures::broadcast(['to_groups' => true]);
    // Launched 11 minutes ago, the insert died after the first learner: `recipient_count` NULL.
    $broadcast->forceFill(['status' => BroadcastStatus::Sending, 'launched_at' => now()->subMinutes(11), 'recipient_count' => null])->save();
    BroadcastDelivery::query()->create(['broadcast_id' => $broadcast->id, 'learner_id' => $learners[0]->id, 'chat_id' => $learners[0]->telegram_user_id, 'locale' => 'ru']);

    $early = app(BroadcastSweeper::class)->sweep(CarbonImmutable::now()->subMinutes(5));
    expect($early['resumed'])->toBe(0)->and($broadcast->fresh()?->recipient_count)->toBeNull();

    $out = app(BroadcastSweeper::class)->sweep();

    expect($out['resumed'])->toBe(1)
        ->and($broadcast->fresh()?->recipient_count)->toBe(5)
        ->and(count(broadcastLearnerIds($broadcast->id)))->toBe(4)
        ->and(count(broadcastGroupIds($broadcast->id)))->toBe(1);
    Queue::assertPushed(SendBroadcastBatchJob::class, 2);
});

it('runs broadcasts:sweep and broadcasts:prune from the console', function (): void {
    $this->artisan('broadcasts:sweep')->assertSuccessful();
    $this->artisan('broadcasts:prune')->assertSuccessful();
});

// --- a test send of the CURRENT content (fix after the review, docs/41 §10) ------------------------------------------------------

/** @return array<string, mixed> a valid form of a message for BroadcastEditor */
function launchForm(array $overrides = []): array
{
    return [
        'title' => 'Новый раздел фраз',
        'kind' => 'message',
        'text' => ['ru' => 'В приложении появился раздел фраз!', 'uz' => 'Ilovada iboralar bo\'limi paydo bo\'ldi!'],
        'image_path' => null,
        'button' => null,
        'to_learners' => true,
        'to_groups' => false,
        'audience' => ['plan' => 'all', 'locales' => [], 'course_ids' => [], 'region_codes' => [], 'onboarded_only' => true],
        ...$overrides,
    ];
}

/** A real PNG under `broadcasts/<40 characters>.png` of the fake disk, as the form stores an upload. */
function launchPicture(string $name = 'A'): string
{
    $path = 'broadcasts/'.str_repeat($name, 40).'.png';
    $png = UploadedFile::fake()->image('t.png', 50, 50);
    Storage::disk('local')->put($path, (string) file_get_contents($png->getPathname()));

    return $path;
}

it('needs a test send made after the last change of the content, and keeps the test sends over a new title, recipients or audience', function (array $before, array $after): void {
    Queue::fake();
    Storage::fake('local');
    BroadcastFixtures::learners(1);
    $editor = app(BroadcastEditor::class);
    $launcher = app(BroadcastLauncher::class);
    $admin = BroadcastFixtures::admin(null);

    $broadcast = $editor->create(launchForm($before), $admin);
    if ($broadcast->isForward()) {
        $broadcast->forceFill(['source_chat_id' => -1001234567890])->save();
    }
    BroadcastFixtures::tested($broadcast);

    // A value that needs the fake disk (the picture) is built here, inside the test.
    $after = array_map(static fn (mixed $value): mixed => $value instanceof Closure ? $value() : $value, $after);
    $editor->update($broadcast, launchForm($after));

    expect(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', true)->exists())->toBeFalse();
    try {
        $launcher->launch($broadcast->fresh(), $admin);
        $this->fail('expected the launch to be refused');
    } catch (BroadcastLaunchException $e) {
        expect($e->reason)->toBe(BroadcastLaunchException::UNTESTED);
    }
    expect($broadcast->fresh()?->status)->toBe(BroadcastStatus::Draft);

    // A new test send of the new content, and the launch goes.
    if ($broadcast->fresh()?->isForward()) {
        $broadcast->fresh()?->forceFill(['source_chat_id' => -1001234567890])->save();
    }
    BroadcastFixtures::tested($broadcast);
    expect(launchBroadcast($broadcast->fresh()))->toBeTrue();
})->with([
    'the text' => [[], ['text' => ['ru' => 'Другой текст', 'uz' => 'Boshqa matn']]],
    'the button' => [[], ['button' => ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz/news']]],
    'the button URL' => [['button' => ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz/news']], ['button' => ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz/other']]],
    'the picture' => [[], ['image_path' => fn (): string => launchPicture()]],
    'the kind' => [[], ['kind' => 'forward', 'text' => null, 'button' => null, 'source_url' => 'https://t.me/muhrla_news/123']],
    'the source post' => [['kind' => 'forward', 'text' => null, 'button' => null, 'source_url' => 'https://t.me/muhrla_news/123'], ['kind' => 'forward', 'text' => null, 'button' => null, 'source_url' => 'https://t.me/muhrla_news/124']],
    'the source channel' => [['kind' => 'forward', 'text' => null, 'button' => null, 'source_url' => 'https://t.me/muhrla_news/123'], ['kind' => 'forward', 'text' => null, 'button' => null, 'source_url' => 'https://t.me/other_news/123']],
]);

it('keeps the test sends when the title, the recipients, the audience or only the spelling of the link change', function (array $before, array $after): void {
    Queue::fake();
    BroadcastFixtures::learners(1);
    $editor = app(BroadcastEditor::class);
    $admin = BroadcastFixtures::admin(null);

    $broadcast = $editor->create(launchForm($before), $admin);
    if ($broadcast->isForward()) {
        $broadcast->forceFill(['source_chat_id' => -1001234567890])->save();
    }
    BroadcastFixtures::tested($broadcast);

    $editor->update($broadcast, launchForm($after));

    expect(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', true)->count())->toBe(1)
        ->and(launchBroadcast($broadcast->fresh()))->toBeTrue();
})->with([
    'the title' => [[], ['title' => 'Переименовано после теста']],
    'the recipients' => [[], ['to_groups' => true]],
    'the audience' => [[], ['audience' => ['plan' => 'pro', 'locales' => ['uz'], 'course_ids' => [], 'region_codes' => [], 'onboarded_only' => true]]],
    'the spelling of the link' => [['kind' => 'forward', 'text' => null, 'button' => null, 'source_url' => 'https://t.me/muhrla_news/123'], ['kind' => 'forward', 'text' => null, 'button' => null, 'source_url' => 't.me/muhrla_news/123?single']],
]);

it('refuses to launch a forward whose channel id no test send stored, as untested', function (): void {
    Queue::fake();
    BroadcastFixtures::learners(1);
    $unverified = Broadcast::factory()->forward(sourceChatId: null)->create();
    BroadcastFixtures::tested($unverified);

    try {
        launchBroadcast($unverified);
        $this->fail('expected the launch to be refused');
    } catch (BroadcastLaunchException $e) {
        expect($e->reason)->toBe(BroadcastLaunchException::UNTESTED);
    }
    expect($unverified->fresh()?->status)->toBe(BroadcastStatus::Draft);

    $unverified->forceFill(['source_chat_id' => -1001234567890])->save();
    expect(launchBroadcast($unverified->fresh()))->toBeTrue();
});
