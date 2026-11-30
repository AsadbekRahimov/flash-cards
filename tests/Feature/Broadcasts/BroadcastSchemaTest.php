<?php

declare(strict_types=1);

/*
 * The tables of the announcements (docs/41 §3): the models and factories write and read them; the keys hold (one delivery per learner
 * / per group and broadcast, any number of test deliveries); the CHECKs of PostgreSQL stop what the enums stop in PHP; a learner's
 * purge and a group's delete take their deliveries, a broadcast's delete takes everything of it; the indexes are exactly the planned
 * ones; the two migrations roll back and forth.
 */

use App\Domain\Broadcasts\Enums\BroadcastDeliveryStatus;
use App\Domain\Broadcasts\Enums\BroadcastKind;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Models\Broadcast;
use App\Models\BroadcastDelivery;
use App\Models\Learner;
use App\Models\TelegramGroup;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

const BROADCAST_MIGRATIONS = [
    '2026_11_30_100001_create_broadcasts_table',
    '2026_11_30_100002_create_broadcast_deliveries_table',
];

/** @return list<string> */
function broadcastIndexNames(string $table): array
{
    $names = array_column(Schema::getIndexes($table), 'name');
    sort($names);

    return array_values(array_filter($names, fn (string $name): bool => ! str_starts_with($name, 'sqlite_autoindex') && $name !== 'primary' && ! str_ends_with($name, '_pkey')));
}

it('creates the two tables with their columns', function (): void {
    expect(Schema::hasColumns('broadcasts', [
        'id', 'title', 'kind', 'text', 'image_path', 'image_file_id', 'button', 'source_url', 'source_chat', 'source_message_id',
        'source_chat_id', 'to_learners', 'to_groups', 'audience', 'status', 'launched_at', 'finished_at', 'created_by_user_id',
        'launched_by_user_id', 'recipient_count', 'totals', 'created_at', 'updated_at',
    ]))->toBeTrue()
        ->and(Schema::hasColumns('broadcast_deliveries', [
            'id', 'broadcast_id', 'learner_id', 'telegram_group_id', 'chat_id', 'is_test', 'locale', 'status', 'message_id', 'sent_at',
            'error_code', 'claimed_at',
        ]))->toBeTrue();
});

it('reads and writes the rows through the models and factories', function (): void {
    $admin = User::factory()->create();
    $broadcast = Broadcast::factory()->withButton()->toGroups()->create(['created_by_user_id' => $admin->id]);
    $learner = Learner::factory()->create(['telegram_user_id' => 700_000_001]);
    $group = TelegramGroup::factory()->create(['chat_id' => -1_000_000_777]);
    $toLearner = BroadcastDelivery::factory()->sent(55)->create(['broadcast_id' => $broadcast->id, 'learner_id' => $learner->id]);
    $toGroup = BroadcastDelivery::factory()->toGroup($group)->create(['broadcast_id' => $broadcast->id, 'locale' => 'uz']);
    $forward = Broadcast::factory()->forward()->create();

    $broadcast = Broadcast::query()->findOrFail($broadcast->id);

    expect($broadcast->status)->toBe(BroadcastStatus::Draft)
        ->and($broadcast->kind)->toBe(BroadcastKind::Message)
        ->and($broadcast->isForward())->toBeFalse()
        ->and($broadcast->hasPicture())->toBeFalse()
        ->and($broadcast->text)->toBe(['ru' => 'Новый раздел фраз уже в приложении!', 'uz' => "Yangi iboralar bo'limi ilovada!"])
        ->and(ksorted((array) $broadcast->button))->toBe(['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz/news'])
        ->and($broadcast->to_learners)->toBeTrue()
        ->and($broadcast->to_groups)->toBeTrue()
        ->and(ksorted($broadcast->audience))->toBe(['course_ids' => [], 'locales' => [], 'onboarded_only' => true, 'plan' => 'all', 'region_codes' => []])
        ->and($broadcast->createdBy?->id)->toBe($admin->id)
        ->and($broadcast->deliveries()->count())->toBe(2)
        ->and($toLearner->fresh()?->status)->toBe(BroadcastDeliveryStatus::Sent)
        ->and($toLearner->fresh()?->message_id)->toBe(55)
        ->and($toLearner->fresh()?->chat_id)->toBe(700_000_001)
        ->and($toLearner->fresh()?->learner?->id)->toBe($learner->id)
        ->and($toGroup->fresh()?->chat_id)->toBe(-1_000_000_777)
        ->and($toGroup->fresh()?->learner_id)->toBeNull()
        ->and($toGroup->fresh()?->group?->id)->toBe($group->id)
        ->and($toGroup->fresh()?->locale)->toBe('uz')
        ->and($forward->fresh()?->isForward())->toBeTrue()
        ->and($forward->fresh()?->source_chat)->toBe('@muhrla_news')
        ->and($forward->fresh()?->source_message_id)->toBe(123)
        ->and($forward->fresh()?->text)->toBeNull();
});

it('allows one delivery per learner and per group and broadcast, and any number of test deliveries', function (): void {
    $delivery = BroadcastDelivery::factory()->create();
    $group = TelegramGroup::factory()->create();
    BroadcastDelivery::factory()->toGroup($group)->create(['broadcast_id' => $delivery->broadcast_id]);

    expect(fn () => DB::transaction(fn () => BroadcastDelivery::factory()->create(['broadcast_id' => $delivery->broadcast_id, 'learner_id' => $delivery->learner_id])))
        ->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => DB::transaction(fn () => BroadcastDelivery::factory()->toGroup($group)->create(['broadcast_id' => $delivery->broadcast_id])))
        ->toThrow(UniqueConstraintViolationException::class);

    BroadcastDelivery::factory()->test(42)->count(2)->create(['broadcast_id' => $delivery->broadcast_id]);
    BroadcastDelivery::factory()->create(['learner_id' => $delivery->learner_id]);
    BroadcastDelivery::factory()->toGroup($group)->create();

    expect(BroadcastDelivery::query()->count())->toBe(6);
});

it('takes the deliveries of a learner with the final purge and of a group with its delete, and keeps the broadcast', function (): void {
    $toLearner = BroadcastDelivery::factory()->create();
    $group = TelegramGroup::factory()->create();
    $toGroup = BroadcastDelivery::factory()->toGroup($group)->create(['broadcast_id' => $toLearner->broadcast_id]);
    $other = BroadcastDelivery::factory()->create(['broadcast_id' => $toLearner->broadcast_id]);

    Learner::withTrashed()->findOrFail($toLearner->learner_id)->forceDelete();
    $group->delete();

    expect(BroadcastDelivery::query()->pluck('id')->all())->toBe([$other->id])
        ->and(Broadcast::query()->count())->toBe(1);

    Broadcast::query()->findOrFail($toLearner->broadcast_id)->delete();
    expect(BroadcastDelivery::query()->count())->toBe(0);
});

it('keeps a broadcast whose author is deleted', function (): void {
    $author = User::factory()->create();
    $broadcast = Broadcast::factory()->create(['created_by_user_id' => $author->id, 'launched_by_user_id' => $author->id]);

    $author->delete();

    expect($broadcast->fresh()?->created_by_user_id)->toBeNull()
        ->and($broadcast->fresh()?->launched_by_user_id)->toBeNull();
});

it('stops a status, a kind, a broadcast without recipients and a delivery with the wrong recipients (PostgreSQL CHECKs)', function (Closure $write): void {
    $delivery = BroadcastDelivery::factory()->create();

    expect(fn () => DB::transaction(fn () => $write($delivery)))->toThrow(QueryException::class);
})->with([
    'broadcast status' => [fn (BroadcastDelivery $d): int => DB::table('broadcasts')->where('id', $d->broadcast_id)->update(['status' => 'closed'])],
    'broadcast kind' => [fn (BroadcastDelivery $d): int => DB::table('broadcasts')->where('id', $d->broadcast_id)->update(['kind' => 'poll'])],
    'no recipients' => [fn (BroadcastDelivery $d): int => DB::table('broadcasts')->where('id', $d->broadcast_id)->update(['to_learners' => false, 'to_groups' => false])],
    'delivery status' => [fn (BroadcastDelivery $d): int => DB::table('broadcast_deliveries')->where('id', $d->id)->update(['status' => 'queued'])],
    'a test delivery with a learner' => [fn (BroadcastDelivery $d): int => DB::table('broadcast_deliveries')->where('id', $d->id)->update(['is_test' => true])],
    'a real delivery without a recipient' => [fn (BroadcastDelivery $d): int => DB::table('broadcast_deliveries')->where('id', $d->id)->update(['learner_id' => null])],
    'a delivery with both recipients' => [fn (BroadcastDelivery $d): int => DB::table('broadcast_deliveries')->where('id', $d->id)->update(['telegram_group_id' => TelegramGroup::factory()->create()->id])],
])->skip(fn (): bool => DB::getDriverName() !== 'pgsql', 'the CHECKs are PostgreSQL only');

it('has exactly the planned indexes', function (): void {
    expect(broadcastIndexNames('broadcasts'))->toBe([])
        ->and(broadcastIndexNames('broadcast_deliveries'))->toBe([
            'broadcast_deliveries_broadcast_id_learner_id_unique',
            'broadcast_deliveries_broadcast_id_telegram_group_id_unique',
            'broadcast_deliveries_learner_id_index',
            'broadcast_deliveries_telegram_group_id_index',
            'broadcast_deliveries_unsent_idx',
        ]);
});

it('keeps only the unsent deliveries in the partial index', function (): void {
    $broadcast = Broadcast::factory()->create();
    $pending = BroadcastDelivery::factory()->create(['broadcast_id' => $broadcast->id]);
    $sending = BroadcastDelivery::factory()->create(['broadcast_id' => $broadcast->id, 'status' => BroadcastDeliveryStatus::Sending]);
    BroadcastDelivery::factory()->sent()->create(['broadcast_id' => $broadcast->id]);

    $query = "SELECT id FROM broadcast_deliveries WHERE broadcast_id = ? AND status IN ('pending','sending') ORDER BY id";
    expect(array_column(DB::select($query, [$broadcast->id]), 'id'))->toBe([$pending->id, $sending->id]);

    if (DB::getDriverName() === 'pgsql') {
        DB::statement('SET LOCAL enable_seqscan = off');
        $plan = implode("\n", array_column(array_map(fn (object $row): array => (array) $row, DB::select('EXPLAIN '.$query, [$broadcast->id])), 'QUERY PLAN'));
        expect($plan)->toContain('broadcast_deliveries_unsent_idx');
    }
});

it('rolls the two tables back and forth', function (): void {
    $migrations = array_map(fn (string $file): object => require database_path("migrations/{$file}.php"), BROADCAST_MIGRATIONS);

    foreach (array_reverse($migrations) as $migration) {
        $migration->down();
    }

    expect(Schema::hasTable('broadcasts'))->toBeFalse()
        ->and(Schema::hasTable('broadcast_deliveries'))->toBeFalse();

    foreach ($migrations as $migration) {
        $migration->up();
    }

    expect(broadcastIndexNames('broadcast_deliveries'))->toContain('broadcast_deliveries_unsent_idx');

    BroadcastDelivery::factory()->create();
    expect(BroadcastDelivery::query()->count())->toBe(1);
});
