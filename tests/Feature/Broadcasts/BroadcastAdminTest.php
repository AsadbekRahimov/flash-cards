<?php

declare(strict_types=1);

/*
 * docs/41 §4.1, B3-B5: the announcements of `/admin`. Active admin only (not a teacher, not an inactive admin, not in `/org`); the form
 * writes a draft through BroadcastEditor with the rules of each kind (a message: both texts, the limit of the caption or the message, a
 * button of three fields or none; a forward: a link to a post and nothing else); after the launch the server refuses everything but the
 * title - also when a crafted Livewire request sets it; the picture (private disk, one announcement's file never taken by another);
 * the test send, the launch (with every refusal worded), the stop and the delete; the list and the status page within their query
 * budgets (docs/20 §1).
 */

use App\Domain\Broadcasts\Enums\BroadcastDeliveryStatus;
use App\Domain\Broadcasts\Enums\BroadcastKind;
use App\Domain\Broadcasts\Enums\BroadcastStatus;
use App\Domain\Broadcasts\Exceptions\BroadcastEditException;
use App\Domain\Broadcasts\Exceptions\BroadcastLaunchException;
use App\Domain\Broadcasts\Services\BroadcastEditor;
use App\Domain\Broadcasts\Services\BroadcastLauncher;
use App\Domain\Broadcasts\Services\BroadcastPruner;
use App\Domain\Broadcasts\Services\BroadcastSweeper;
use App\Domain\Telegram\Contracts\TelegramClient;
use App\Domain\Telegram\DTO\ChatInfo;
use App\Domain\Telegram\DTO\ChatMemberInfo;
use App\Filament\Resources\BroadcastResource;
use App\Filament\Resources\BroadcastResource\Pages\CreateBroadcast;
use App\Filament\Resources\BroadcastResource\Pages\EditBroadcast;
use App\Filament\Resources\BroadcastResource\Pages\ListBroadcasts;
use App\Filament\Resources\BroadcastResource\Pages\ViewBroadcast;
use App\Models\AuditLog;
use App\Models\Broadcast;
use App\Models\BroadcastDelivery;
use App\Models\Course;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Broadcasts\BroadcastFixtures;
use Tests\Support\FakeTelegramClient;
use Tests\Support\FilamentQueryBudget;
use Tests\Support\QueryLog;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app()->setLocale('ru');
    // A token with the bot's numeric id: the admin check of a channel asks getChatMember for it.
    config(['broadcasts.send_per_second' => 0, 'telegram.bot_token' => '123456789:AAHtesttesttesttesttesttesttesttest']);
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->create([
        'is_active' => true,
        'telegram_user_id' => 555_000_111,
        'two_factor_secret' => 'stub',
        'two_factor_recovery_codes' => [],
        'two_factor_confirmed_at' => now(),
    ]);
    $this->admin->assignRole('admin');
    $this->actingAs($this->admin);
    $this->tg = new FakeTelegramClient;
    $this->app->instance(TelegramClient::class, $this->tg);
    Storage::fake('local');
});

/** @return array<string, mixed> a valid form of a message */
function broadcastForm(array $overrides = []): array
{
    return [
        'title' => 'Новый раздел фраз',
        'kind' => 'message',
        'text' => ['ru' => 'В приложении появился раздел фраз!', 'uz' => 'Ilovada iboralar bo\'limi paydo bo\'ldi!'],
        'image_path' => null,
        'button' => ['label' => ['ru' => '', 'uz' => ''], 'url' => ''],
        'to_learners' => true,
        'to_groups' => false,
        'audience' => ['plan' => 'all', 'locales' => [], 'course_ids' => [], 'region_codes' => [], 'onboarded_only' => true],
        ...$overrides,
    ];
}

/** @return array<string, mixed> a valid form of a forward */
function forwardForm(array $overrides = []): array
{
    return broadcastForm(['kind' => 'forward', 'text' => null, 'button' => null, 'source_url' => 'https://t.me/muhrla_news/123', ...$overrides]);
}

/** A stored upload of the form: a real PNG under `broadcasts/<40 characters>.png` of the fake disk. */
function storedBroadcastPicture(string $name = 'A'): string
{
    $path = 'broadcasts/'.str_repeat($name, 40).'.png';
    $png = UploadedFile::fake()->image('t.png', 50, 50);
    Storage::disk('local')->put($path, (string) file_get_contents($png->getPathname()));

    return $path;
}

/** Titles of the notifications sent since the last call. */
function broadcastNotices(): array
{
    $mailbox = app(NotificationMailbox::class);
    $mailbox->flush();

    return array_map(static fn (array $n): ?string => $n['title'] ?? null, $mailbox->pull());
}

// --- access --------------------------------------------------------------------------------------------------------------

it('closes the announcements to teachers and inactive admins and keeps them out of /org', function (): void {
    $broadcast = BroadcastFixtures::broadcast();
    $teacher = User::factory()->create(['is_active' => true]);
    $teacher->assignRole('teacher');
    $inactive = User::factory()->create(['is_active' => false]);
    $inactive->assignRole('admin');

    foreach ([$teacher, $inactive] as $user) {
        $this->actingAs($user)->get('/admin/broadcasts')->assertForbidden();
        $this->actingAs($user)->get("/admin/broadcasts/{$broadcast->id}/status")->assertForbidden();
        expect(BroadcastResource::canViewAny())->toBeFalse()
            ->and($user->can('run', $broadcast))->toBeFalse()
            ->and($user->can('view', $broadcast))->toBeFalse()
            ->and($user->can('create', Broadcast::class))->toBeFalse();
    }

    $this->actingAs($teacher);
    Livewire::test(EditBroadcast::class, ['record' => $broadcast->id])->assertForbidden();
    Livewire::test(ViewBroadcast::class, ['record' => $broadcast->id])->assertForbidden();

    expect(Filament::getPanel('org')->getResources())->not->toContain(BroadcastResource::class)
        ->and(Filament::getPanel('admin')->getResources())->toContain(BroadcastResource::class);
});

it('lets an active admin in, and delete only a draft', function (): void {
    $this->withSession(['2fa.web.passed_at' => now()->timestamp, '2fa.web.user_id' => $this->admin->id])
        ->get('/admin/broadcasts')->assertOk();

    expect($this->admin->can('run', BroadcastFixtures::broadcast()))->toBeTrue()
        ->and($this->admin->can('delete', BroadcastFixtures::broadcast()))->toBeTrue()
        ->and($this->admin->can('delete', BroadcastFixtures::broadcast(['status' => BroadcastStatus::Sent])))->toBeFalse()
        ->and($this->admin->can('deleteAny', Broadcast::class))->toBeFalse();
});

// --- the form: a message ---------------------------------------------------------------------------------------------------

it('creates a draft of a message with the button, both recipients and the creator', function (): void {
    $course = Course::factory()->create();

    Livewire::test(CreateBroadcast::class)
        ->fillForm(broadcastForm([
            'button' => ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz/phrases'],
            'to_groups' => true,
            'audience' => ['plan' => 'pro', 'locales' => ['uz'], 'course_ids' => [$course->id], 'region_codes' => ['UZ-SA', 'other'], 'onboarded_only' => true],
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $broadcast = Broadcast::query()->sole();
    expect($broadcast->status)->toBe(BroadcastStatus::Draft)
        ->and($broadcast->kind)->toBe(BroadcastKind::Message)
        ->and($broadcast->created_by_user_id)->toBe($this->admin->id)
        ->and($broadcast->text)->toBe(['ru' => 'В приложении появился раздел фраз!', 'uz' => 'Ilovada iboralar bo\'limi paydo bo\'ldi!'])
        // jsonb keeps no key order (PostgreSQL sorts them): compare as a set.
        ->and($broadcast->button)->toEqual(['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz/phrases'])
        ->and($broadcast->to_learners)->toBeTrue()
        ->and($broadcast->to_groups)->toBeTrue()
        ->and($broadcast->source_url)->toBeNull()
        ->and($broadcast->audience)->toBe(['plan' => 'pro', 'locales' => ['uz'], 'course_ids' => [$course->id], 'region_codes' => ['UZ-SA', 'other'], 'onboarded_only' => true]);
});

it('refuses on the form a text without Uzbek and a text over 4096, and keeps nothing', function (): void {
    Livewire::test(CreateBroadcast::class)
        ->fillForm(broadcastForm(['text' => ['ru' => 'Только русский', 'uz' => '']]))
        ->call('create')
        ->assertHasFormErrors(['text.uz']);

    Livewire::test(CreateBroadcast::class)
        ->fillForm(broadcastForm(['text' => ['ru' => str_repeat('я', 4097), 'uz' => 'a']]))
        ->call('create')
        ->assertHasFormErrors(['text.ru']);

    expect(Broadcast::query()->count())->toBe(0);
});

it('shows the form of the chosen kind only and the preview in both languages', function (): void {
    Livewire::test(CreateBroadcast::class)
        ->assertFormFieldIsVisible('text.ru')
        ->assertFormFieldIsHidden('source_url')
        ->fillForm(broadcastForm(['button' => ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz']]))
        ->assertSee('RU: В приложении появился раздел фраз!')
        ->assertSee('[Открыть]')
        ->assertSee('UZ: Ilovada iboralar')
        ->assertSee('[Ochish]')
        ->set('data.kind', 'forward')
        ->assertFormFieldIsHidden('text.ru')
        ->assertFormFieldIsHidden('image_path')
        ->assertFormFieldIsHidden('button.url')
        ->assertFormFieldIsVisible('source_url')
        ->set('data.source_url', 'https://t.me/muhrla_news/5')
        ->assertSee('Пост по ссылке https://t.me/muhrla_news/5 будет переслан как есть');
});

it('refuses in the service what the form would let through', function (array $data, string $reason): void {
    expect(fn () => app(BroadcastEditor::class)->create($data, $this->admin))
        ->toThrow(BroadcastEditException::class, 'The broadcast cannot be saved: '.$reason.'.');
})->with([
    'no title' => [fn () => broadcastForm(['title' => ' ']), BroadcastEditException::TITLE],
    'a title over 120' => [fn () => broadcastForm(['title' => str_repeat('я', 121)]), BroadcastEditException::TITLE],
    'an unknown kind' => [fn () => broadcastForm(['kind' => 'poll']), BroadcastEditException::KIND],
    'no Uzbek text' => [fn () => broadcastForm(['text' => ['ru' => 'Текст', 'uz' => ' ']]), BroadcastEditException::TEXT],
    'no text at all' => [fn () => broadcastForm(['text' => null]), BroadcastEditException::TEXT],
    'a text over 4096' => [fn () => broadcastForm(['text' => ['ru' => 'Текст', 'uz' => str_repeat('a', 4097)]]), BroadcastEditException::TEXT],
    'an emoji text over 4096 units' => [fn () => broadcastForm(['text' => ['ru' => str_repeat('😀', 2049), 'uz' => 'a']]), BroadcastEditException::TEXT],
    'a button without the Uzbek label' => [fn () => broadcastForm(['button' => ['label' => ['ru' => 'Открыть', 'uz' => ''], 'url' => 'https://muhrla.uz']]), BroadcastEditException::BUTTON],
    'a button without the address' => [fn () => broadcastForm(['button' => ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => '']]), BroadcastEditException::BUTTON],
    'a label over 40' => [fn () => broadcastForm(['button' => ['label' => ['ru' => str_repeat('я', 41), 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz']]), BroadcastEditException::BUTTON],
    'an address that is not http(s)' => [fn () => broadcastForm(['button' => ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'tg://resolve?domain=x']]), BroadcastEditException::BUTTON],
    'nobody ticked' => [fn () => broadcastForm(['to_learners' => false, 'to_groups' => false]), BroadcastEditException::RECIPIENTS],
    'an unknown region' => [fn () => broadcastForm(['audience' => ['plan' => 'all', 'region_codes' => ['UZ-XX']]]), BroadcastEditException::AUDIENCE],
    'an unknown language' => [fn () => broadcastForm(['audience' => ['plan' => 'all', 'locales' => ['en']]]), BroadcastEditException::AUDIENCE],
    'an unknown course' => [fn () => broadcastForm(['audience' => ['plan' => 'all', 'course_ids' => [999_999]]]), BroadcastEditException::AUDIENCE],
    'an unknown plan' => [fn () => broadcastForm(['audience' => ['plan' => 'vip']]), BroadcastEditException::AUDIENCE],
    'a path that is not an upload' => [fn () => broadcastForm(['image_path' => '../../.env']), BroadcastEditException::IMAGE],
    'a stored file that is not there' => [fn () => broadcastForm(['image_path' => 'broadcasts/'.str_repeat('a', 40).'.png']), BroadcastEditException::IMAGE],
]);

it('keeps the limits of the text on both sides: 4096 without a picture, 1024 with one', function (): void {
    $editor = app(BroadcastEditor::class);

    // The edge itself goes through; one unit more does not.
    expect($editor->create(broadcastForm(['text' => ['ru' => str_repeat('я', 4096), 'uz' => str_repeat('a', 4096)]]), $this->admin)->exists)->toBeTrue();

    $picture = storedBroadcastPicture();
    expect($editor->create(broadcastForm(['image_path' => $picture, 'text' => ['ru' => str_repeat('я', 1024), 'uz' => str_repeat('a', 1024)]]), $this->admin)->image_path)->toBe($picture);

    $other = storedBroadcastPicture('B');
    expect(fn () => $editor->create(broadcastForm(['image_path' => $other, 'text' => ['ru' => 'a', 'uz' => str_repeat('a', 1025)]]), $this->admin))
        ->toThrow(fn (BroadcastEditException $e) => expect($e->reason)->toBe(BroadcastEditException::TEXT));
});

it('takes a button of all three fields or of none', function (): void {
    $editor = app(BroadcastEditor::class);

    $none = $editor->create(broadcastForm(['button' => ['label' => ['ru' => '', 'uz' => ''], 'url' => '']]), $this->admin);
    $absent = $editor->create(broadcastForm(['button' => null]), $this->admin);
    $all = $editor->create(broadcastForm(['button' => ['label' => ['ru' => ' Открыть ', 'uz' => 'Ochish'], 'url' => ' https://muhrla.uz ']]), $this->admin);

    expect($none->button)->toBeNull()
        ->and($absent->button)->toBeNull()
        ->and($all->button)->toEqual(['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz']);
});

// --- the form: a forward ---------------------------------------------------------------------------------------------------

it('creates a forward from a link: the channel and the post number kept, no text, picture or button', function (): void {
    Livewire::test(CreateBroadcast::class)
        ->fillForm(['title' => 'Пост про лигу', 'kind' => 'forward', 'source_url' => 'https://t.me/muhrla_news/123?single', 'to_learners' => true, 'to_groups' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $broadcast = Broadcast::query()->sole();
    expect($broadcast->kind)->toBe(BroadcastKind::Forward)
        ->and($broadcast->source_url)->toBe('https://t.me/muhrla_news/123?single')
        ->and($broadcast->source_chat)->toBe('@muhrla_news')
        ->and($broadcast->source_message_id)->toBe(123)
        ->and($broadcast->text)->toBeNull()
        ->and($broadcast->button)->toBeNull()
        ->and($broadcast->image_path)->toBeNull();

    // A private channel: `t.me/c/<id>/<post>` is `-100<id>`.
    $private = app(BroadcastEditor::class)->create(forwardForm(['source_url' => 't.me/c/1234567890/77']), $this->admin);
    expect($private->source_chat)->toBe('-1001234567890')->and($private->source_message_id)->toBe(77);
});

it('refuses a forward with a text, a picture or a button of its own, and a link that is not a post', function (array $data, string $reason): void {
    expect(fn () => app(BroadcastEditor::class)->create($data, $this->admin))
        ->toThrow(BroadcastEditException::class, 'The broadcast cannot be saved: '.$reason.'.');
})->with([
    'a button' => [fn () => forwardForm(['button' => ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz']]), BroadcastEditException::FORWARD_CONTENT],
    'a half filled button' => [fn () => forwardForm(['button' => ['label' => ['ru' => 'Открыть', 'uz' => ''], 'url' => '']]), BroadcastEditException::FORWARD_CONTENT],
    'a text' => [fn () => forwardForm(['text' => ['ru' => 'Свой текст', 'uz' => '']]), BroadcastEditException::FORWARD_CONTENT],
    'a picture' => [fn () => forwardForm(['image_path' => 'broadcasts/'.str_repeat('a', 40).'.png']), BroadcastEditException::FORWARD_CONTENT],
    'no link' => [fn () => forwardForm(['source_url' => '']), BroadcastEditException::SOURCE],
    'a link of a channel without a post' => [fn () => forwardForm(['source_url' => 'https://t.me/muhrla_news']), BroadcastEditException::SOURCE],
    'an invite link' => [fn () => forwardForm(['source_url' => 'https://t.me/+AbCdEf']), BroadcastEditException::SOURCE],
    'a site that is not Telegram' => [fn () => forwardForm(['source_url' => 'https://example.com/muhrla_news/123']), BroadcastEditException::SOURCE],
    'no recipients' => [fn () => forwardForm(['to_learners' => false, 'to_groups' => false]), BroadcastEditException::RECIPIENTS],
]);

it('forgets the numeric id of the old channel when the link of a draft changes', function (): void {
    $editor = app(BroadcastEditor::class);
    $broadcast = $editor->create(forwardForm(), $this->admin);
    $broadcast->forceFill(['source_chat_id' => -1001234567890])->save();

    $editor->update($broadcast, forwardForm(['title' => 'Другое название', 'source_url' => 'https://t.me/muhrla_news/124']));
    expect($broadcast->fresh()?->source_chat_id)->toBe(-1001234567890)->and($broadcast->fresh()?->source_message_id)->toBe(124);

    $editor->update($broadcast, forwardForm(['source_url' => 'https://t.me/other_channel/5']));
    expect($broadcast->fresh()?->source_chat_id)->toBeNull()->and($broadcast->fresh()?->source_chat)->toBe('@other_channel');
});

// --- the picture -------------------------------------------------------------------------------------------------------------

it('stores the picture privately under a random name, and replaces it: the old file and Telegram\'s id of it go', function (): void {
    Livewire::test(CreateBroadcast::class)
        ->fillForm(broadcastForm(['image_path' => UploadedFile::fake()->image('../My Photo.png', 600, 400)]))
        ->call('create')
        ->assertHasNoFormErrors();

    $broadcast = Broadcast::query()->sole();
    expect($broadcast->image_path)->toMatch('~\Abroadcasts/[A-Za-z0-9]{40}\.png\z~');
    Storage::disk('local')->assertExists($broadcast->image_path);

    $old = $broadcast->image_path;
    $broadcast->forceFill(['image_file_id' => 'AgAD-old'])->save();
    $new = storedBroadcastPicture('N');
    app(BroadcastEditor::class)->update($broadcast, broadcastForm(['image_path' => $new]));

    expect($broadcast->fresh()?->image_path)->toBe($new)->and($broadcast->fresh()?->image_file_id)->toBeNull();
    Storage::disk('local')->assertMissing($old);
    Storage::disk('local')->assertExists($new);
});

it('deletes the file when the picture is taken off or the draft becomes a forward, and keeps it when the form saves it again', function (): void {
    $editor = app(BroadcastEditor::class);
    $path = storedBroadcastPicture();
    $broadcast = $editor->create(broadcastForm(['image_path' => $path]), $this->admin);

    $editor->update($broadcast, broadcastForm(['image_path' => $path, 'title' => 'Тот же файл']));
    Storage::disk('local')->assertExists($path);

    $editor->update($broadcast, broadcastForm(['image_path' => null]));
    Storage::disk('local')->assertMissing($path);
    expect($broadcast->fresh()?->image_path)->toBeNull();

    $second = storedBroadcastPicture('S');
    $other = $editor->create(broadcastForm(['image_path' => $second]), $this->admin);
    $editor->update($other, forwardForm());
    Storage::disk('local')->assertMissing($second);
    expect($other->fresh()?->kind)->toBe(BroadcastKind::Forward)->and($other->fresh()?->image_path)->toBeNull();
});

it('refuses a picture of another type or over the size limit', function (): void {
    config(['broadcasts.image_max_kb' => 50]);

    Livewire::test(CreateBroadcast::class)
        ->fillForm(broadcastForm(['image_path' => UploadedFile::fake()->create('note.gif', 10, 'image/gif')]))
        ->call('create')
        ->assertHasFormErrors(['image_path']);

    Livewire::test(CreateBroadcast::class)
        ->fillForm(broadcastForm(['image_path' => UploadedFile::fake()->image('big.png')->size(200)]))
        ->call('create')
        ->assertHasFormErrors(['image_path']);

    // A stored file the form would not have accepted (the limit is read again by the service).
    $big = 'broadcasts/'.str_repeat('G', 40).'.png';
    $png = UploadedFile::fake()->image('b.png', 20, 20);
    Storage::disk('local')->put($big, (string) file_get_contents($png->getPathname()).str_repeat('0', 60_000));

    expect(fn () => app(BroadcastEditor::class)->create(broadcastForm(['image_path' => $big]), $this->admin))
        ->toThrow(fn (BroadcastEditException $e) => expect($e->reason)->toBe(BroadcastEditException::IMAGE));

    expect(Broadcast::query()->count())->toBe(0);
});

it('refuses the picture of another announcement and never deletes a file another one still refers to', function (): void {
    $theirs = storedBroadcastPicture('T');
    $other = BroadcastFixtures::broadcast(['image_path' => $theirs, 'status' => BroadcastStatus::Sent, 'launched_at' => now()]);
    $editor = app(BroadcastEditor::class);

    // A crafted form pointing at the other one's file: refused on create and on update.
    expect(fn () => $editor->create(broadcastForm(['image_path' => $theirs]), $this->admin))
        ->toThrow(fn (BroadcastEditException $e) => expect($e->reason)->toBe(BroadcastEditException::IMAGE));
    $draft = $editor->create(broadcastForm(), $this->admin);
    expect(fn () => $editor->update($draft, broadcastForm(['image_path' => $theirs])))
        ->toThrow(fn (BroadcastEditException $e) => expect($e->reason)->toBe(BroadcastEditException::IMAGE));

    // Should two rows refer to one file anyway (data from before this check), deleting one keeps the file for the other.
    $draft->forceFill(['image_path' => $theirs])->save();
    expect($editor->delete($draft->fresh()))->toBeTrue();
    Storage::disk('local')->assertExists($theirs);
    expect($other->fresh()?->image_path)->toBe($theirs)
        ->and(BroadcastEditor::deleteImageIfUnused($theirs))->toBeFalse();
});

// --- edit: a draft in place, a launched one locked ------------------------------------------------------------------------------

it('edits a draft in place and opens the form with the stored values', function (): void {
    $broadcast = BroadcastFixtures::broadcast(['to_groups' => true]);

    Livewire::test(EditBroadcast::class, ['record' => $broadcast->id])
        ->assertFormSet(['title' => $broadcast->title, 'kind' => 'message', 'to_groups' => true, 'text.ru' => 'Новый раздел фраз уже в приложении!'])
        ->fillForm(broadcastForm(['text' => ['ru' => 'Новый текст', 'uz' => 'Yangi matn'], 'to_groups' => false]))
        ->call('save')
        ->assertHasNoFormErrors();

    $broadcast->refresh();
    expect($broadcast->text)->toBe(['ru' => 'Новый текст', 'uz' => 'Yangi matn'])->and($broadcast->to_groups)->toBeFalse();
});

it('keeps everything but the title of a launched announcement, also from a crafted Livewire request', function (): void {
    $broadcast = BroadcastFixtures::broadcast(['status' => BroadcastStatus::Sending, 'launched_at' => now(), 'to_groups' => true, 'title' => 'Старое']);

    Livewire::test(EditBroadcast::class, ['record' => $broadcast->id])
        ->assertFormFieldIsDisabled('text.ru')
        ->assertFormFieldIsDisabled('kind')
        ->assertFormFieldIsDisabled('recipientsSection.to_groups')
        ->assertFormFieldIsEnabled('title')
        ->assertSee('Объявление уже запущено')
        ->set('data.text.ru', 'Взломанный текст')
        ->set('data.to_groups', false)
        ->set('data.audience.plan', 'pro')
        ->set('data.title', 'Новое название')
        ->call('save');

    $broadcast->refresh();
    expect($broadcast->text['ru'])->toBe('Новый раздел фраз уже в приложении!')
        ->and($broadcast->to_groups)->toBeTrue()
        ->and($broadcast->audience['plan'])->toBe('all')
        ->and($broadcast->title)->toBe('Новое название');
});

it('refuses in the service any locked field of a launched announcement that would change', function (string $field, mixed $value): void {
    $broadcast = BroadcastFixtures::broadcast(['status' => BroadcastStatus::Sent, 'launched_at' => now(), 'finished_at' => now(), 'recipient_count' => 0]);

    expect(fn () => app(BroadcastEditor::class)->update($broadcast, ['title' => $broadcast->title, $field => $value]))
        ->toThrow(fn (BroadcastEditException $e) => expect($e->reason)->toBe(BroadcastEditException::LOCKED));
})->with([
    'kind' => ['kind', 'forward'],
    'text' => ['text', ['ru' => 'Другой', 'uz' => 'Boshqa']],
    'picture' => ['image_path', 'broadcasts/'.str_repeat('b', 40).'.png'],
    'button' => ['button', ['label' => ['ru' => 'Открыть', 'uz' => 'Ochish'], 'url' => 'https://muhrla.uz']],
    'source' => ['source_url', 'https://t.me/muhrla_news/9'],
    'learners' => ['to_learners', false],
    'groups' => ['to_groups', true],
    'audience' => ['audience', ['plan' => 'pro']],
]);

it('lets a launched or stopped announcement change its title only, and takes the unchanged fields of the form', function (): void {
    $editor = app(BroadcastEditor::class);
    $sending = BroadcastFixtures::broadcast(['status' => BroadcastStatus::Sending, 'launched_at' => now()]);
    $same = ['text' => $sending->text, 'kind' => 'message', 'to_learners' => true, 'to_groups' => false, 'audience' => $sending->audience, 'button' => null, 'image_path' => null];

    $editor->update($sending, ['title' => 'Другое', ...$same]);
    expect($sending->fresh()?->title)->toBe('Другое')->and($sending->fresh()?->text)->toBe($sending->text);

    // The fields of a disabled form arrive empty or as the stored value: both are "unchanged".
    $editor->update($sending, ['title' => 'Ещё', 'text' => [], 'audience' => [], 'button' => ['label' => ['ru' => '', 'uz' => ''], 'url' => '']]);
    expect($sending->fresh()?->title)->toBe('Ещё');

    $cancelled = BroadcastFixtures::broadcast(['status' => BroadcastStatus::Cancelled, 'launched_at' => now()->subDay(), 'finished_at' => now()]);
    $editor->update($cancelled, ['title' => 'Итоги']);
    expect($cancelled->fresh()?->title)->toBe('Итоги');
});

it('keeps the locked fields when a form opened on a draft is saved after the launch', function (): void {
    $broadcast = BroadcastFixtures::broadcast();
    $page = Livewire::test(EditBroadcast::class, ['record' => $broadcast->id]);
    Broadcast::query()->whereKey($broadcast->id)->update(['status' => BroadcastStatus::Sending->value]);

    $page->fillForm(broadcastForm(['text' => ['ru' => 'Поздно', 'uz' => 'Kech']]))->call('save');

    // The save request reads the announcement again: its locked fields are not taken from the form any more, only the title is.
    expect($broadcast->fresh()?->text['ru'])->toBe('Новый раздел фраз уже в приложении!')
        ->and($broadcast->fresh()?->title)->toBe('Новый раздел фраз');
});

// --- recipients, test send, launch, stop, delete ------------------------------------------------------------------------------

it('counts the recipients on the button only: the learners and the groups, one statement each', function (): void {
    BroadcastFixtures::learners(3);
    BroadcastFixtures::groups(2);
    BroadcastFixtures::groups(1, ['status' => 'pending']);

    $page = Livewire::test(CreateBroadcast::class)->fillForm(broadcastForm(['to_groups' => true]));
    $render = QueryLog::during(fn () => $page->set('data.title', 'Ещё'));
    expect(QueryLog::matching($render, '/from "learners"|from "telegram_groups"/'))->toBe([]);

    $queries = QueryLog::during(fn () => $page->callAction(TestAction::make('countRecipients')->schemaComponent('recipientsSection', 'form')));

    expect(broadcastNotices())->toContain('Получателей сейчас: ученики — 3, группы — 2')
        ->and(QueryLog::matching($queries, '/from "learners"/'))->toHaveCount(1)
        ->and(QueryLog::matching($queries, '/from "telegram_groups"/'))->toHaveCount(1);
})->skip(fn (): bool => ! class_exists(TestAction::class), 'TestAction is not available');

it('sends the announcement to the admin\'s own Telegram in the chosen language and reports each outcome', function (): void {
    $broadcast = BroadcastFixtures::broadcast();

    Livewire::test(EditBroadcast::class, ['record' => $broadcast->id])->callAction('testSend', ['locale' => 'uz']);

    $test = BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->sole();
    expect($test->is_test)->toBeTrue()
        ->and($test->status)->toBe(BroadcastDeliveryStatus::Sent)
        ->and($test->locale)->toBe('uz')
        ->and($this->tg->textMessages[0]['chat_id'])->toBe(555_000_111)
        ->and($this->tg->textMessages[0]['text'])->toBe("Yangi iboralar bo'limi ilovada!")
        ->and(broadcastNotices())->toBe(['Объявление отправлено вам в Telegram']);

    $this->tg->failSends = 1;
    $this->tg->failSendsForbidden = 'blocked';
    Livewire::test(EditBroadcast::class, ['record' => $broadcast->id])->callAction('testSend', ['locale' => 'ru']);
    expect(broadcastNotices()[0])->toStartWith('Telegram не доставил сообщение');
});

it('disables the test send for an admin without Telegram', function (): void {
    $this->admin->forceFill(['telegram_user_id' => null])->save();

    Livewire::test(EditBroadcast::class, ['record' => BroadcastFixtures::broadcast()->id])->assertActionDisabled('testSend');
});

it('words the refusals of the test send: the channel without the bot as an administrator, the post deleted', function (): void {
    $forward = Broadcast::factory()->forward()->create();
    $this->tg->chats['@muhrla_news'] = new ChatInfo(-1001234567890, 'channel', 'Muhrla News', 'muhrla_news');
    $this->tg->chatMembersByUser[123456789] = new ChatMemberInfo('member', true);

    Livewire::test(EditBroadcast::class, ['record' => $forward->id])->callAction('testSend', ['locale' => 'ru']);
    expect(broadcastNotices())->toBe(['Добавьте бота администратором канала: без этого пересылка не проверяется и не запускается.']);

    $this->tg->chatMembersByUser[123456789] = new ChatMemberInfo('administrator', true);
    $this->tg->failSends = 1;
    $this->tg->failSendsBadRequest = 'message to forward not found';
    Livewire::test(EditBroadcast::class, ['record' => $forward->id])->callAction('testSend', ['locale' => 'ru']);
    expect(broadcastNotices())->toBe(['Пост не найден: он удалён или в ссылке указан неверный номер.']);

    $this->tg->failSends = 0;
    Livewire::test(EditBroadcast::class, ['record' => $forward->id])->callAction('testSend', ['locale' => 'ru']);
    expect(broadcastNotices())->toBe(['Объявление отправлено вам в Telegram'])
        ->and($this->tg->forwards)->toHaveCount(1);
});

it('refuses the launch without a test send (untested), then launches after one, once, naming the numbers in the dialog', function (): void {
    Queue::fake();
    BroadcastFixtures::learners(3);
    BroadcastFixtures::groups(2);
    $broadcast = BroadcastFixtures::broadcast(['to_groups' => true]);

    Livewire::test(EditBroadcast::class, ['record' => $broadcast->id])
        ->mountAction('launch')
        ->assertMountedActionModalSee(['Объявление уйдёт: ученикам — 3, группам — 2'])
        ->callMountedAction();

    expect($broadcast->fresh()?->status)->toBe(BroadcastStatus::Draft)
        ->and(broadcastNotices())->toBe(['Сначала отправьте объявление себе и убедитесь, что оно дошло: без тестовой отправки запуск невозможен. После изменения текста, картинки, кнопки, вида или ссылки на пост тестовую отправку нужно повторить.']);

    BroadcastFixtures::tested($broadcast);
    Livewire::test(EditBroadcast::class, ['record' => $broadcast->id])->callAction('launch');

    $broadcast->refresh();
    expect($broadcast->status)->toBe(BroadcastStatus::Sending)
        ->and($broadcast->recipient_count)->toBe(5)
        ->and($broadcast->launched_by_user_id)->toBe($this->admin->id)
        ->and(broadcastNotices())->toBe(['Объявление запущено: 5 получателей'])
        ->and(AuditLog::query()->where('action', BroadcastLauncher::AUDIT_LAUNCHED)->count())->toBe(1)
        ->and(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('is_test', false)->count())->toBe(5);

    // A second click (the page was opened before): nothing is launched twice.
    $stale = Livewire::test(EditBroadcast::class, ['record' => $broadcast->id])->assertActionHidden('launch');
    expect(app(BroadcastLauncher::class)->launch($broadcast, $this->admin))->toBeFalse()
        ->and(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->count())->toBe(6)
        ->and($stale)->not->toBeNull();
});

it('names only the chosen recipients in the launch dialog', function (): void {
    BroadcastFixtures::learners(2);
    BroadcastFixtures::groups(4);

    Livewire::test(EditBroadcast::class, ['record' => BroadcastFixtures::broadcast(['to_learners' => false, 'to_groups' => true])->id])
        ->mountAction('launch')
        ->assertMountedActionModalSee('ученикам — никому, группам — 4');
});

it('words the refusals of the launch from the service: a forward with a button, a text that does not fit', function (): void {
    Queue::fake();
    $forward = Broadcast::factory()->forward()->withButton()->create();
    BroadcastFixtures::tested($forward);
    $long = BroadcastFixtures::broadcast(['text' => ['ru' => str_repeat('я', 4097), 'uz' => 'a']]);
    BroadcastFixtures::tested($long);

    Livewire::test(EditBroadcast::class, ['record' => $forward->id])->callAction('launch');
    Livewire::test(EditBroadcast::class, ['record' => $long->id])->callAction('launch');

    expect(broadcastNotices())->toBe([
        'У пересылаемого поста не бывает кнопки: уберите её.',
        'Текст пуст или не помещается в сообщение Telegram на одном из языков (с картинкой — до 1 024 символов, без неё — до 4 096).',
    ])
        ->and(Broadcast::query()->where('status', BroadcastStatus::Draft->value)->count())->toBe(2);
});

it('stops a broadcast from the page, once, and then hides the actions', function (): void {
    Queue::fake();
    $broadcast = BroadcastFixtures::launched(2);

    Livewire::test(EditBroadcast::class, ['record' => $broadcast->id])
        ->assertActionVisible('cancel')
        ->assertActionVisible('testSend')
        ->callAction('cancel');

    expect($broadcast->fresh()?->status)->toBe(BroadcastStatus::Cancelled)
        ->and(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->where('status', 'pending')->count())->toBe(0)
        ->and(AuditLog::query()->where('action', BroadcastLauncher::AUDIT_CANCELLED)->where('user_id', $this->admin->id)->count())->toBe(1)
        ->and(broadcastNotices())->toBe(['Рассылка остановлена']);

    Livewire::test(EditBroadcast::class, ['record' => $broadcast->id])
        ->assertActionHidden('cancel')
        ->assertActionHidden('launch')
        ->assertActionHidden('testSend')
        ->assertActionHidden('delete')
        ->assertActionVisible('status');
});

it('deletes a draft with its picture, and never a launched announcement', function (): void {
    $path = storedBroadcastPicture('D');
    $draft = BroadcastFixtures::broadcast(['image_path' => $path]);
    $sent = BroadcastFixtures::broadcast(['status' => BroadcastStatus::Sent, 'launched_at' => now()->subDay()]);

    Livewire::test(EditBroadcast::class, ['record' => $draft->id])->callAction('delete');

    expect(Broadcast::query()->find($draft->id))->toBeNull();
    Storage::disk('local')->assertMissing($path);
    expect(app(BroadcastEditor::class)->delete($sent))->toBeFalse()
        ->and(Broadcast::query()->find($sent->id))->not->toBeNull();
});

// --- the list ----------------------------------------------------------------------------------------------------------------

it('lists the announcements within the query budget: no statement per row', function (): void {
    $fill = function (int $rows): void {
        for ($i = Broadcast::query()->count(); $i < $rows; $i++) {
            Broadcast::factory()->create([
                'status' => [BroadcastStatus::Draft, BroadcastStatus::Sending, BroadcastStatus::Sent][$i % 3],
                'kind' => $i % 2 === 0 ? BroadcastKind::Message : BroadcastKind::Forward,
                'recipient_count' => $i,
            ]);
        }
    };

    $queries = FilamentQueryBudget::assert(ListBroadcasts::class, $fill, ceiling: 6);

    expect(count($queries[FilamentQueryBudget::SMALL]))->toBe(count($queries[FilamentQueryBudget::LARGE]))
        // The records of the page (with the count of the table's page), the filters' options: 4 statements whatever the rows.
        ->and(count($queries[FilamentQueryBudget::LARGE]))->toBe(4)
        ->and(QueryLog::matching($queries[FilamentQueryBudget::LARGE], '/"text"|"totals"|select \* from "broadcasts"/'))->toBe([]);
});

it('opens the list, the form of a draft and of a launched announcement', function (): void {
    $draft = BroadcastFixtures::broadcast();
    $sent = BroadcastFixtures::broadcast(['status' => BroadcastStatus::Sent, 'launched_at' => now(), 'title' => 'Разосланное']);

    Livewire::test(ListBroadcasts::class)->assertCanSeeTableRecords([$draft, $sent])->assertSee('Разосланное')->assertSee('Черновик')->assertSee('Разослано');
    Livewire::test(EditBroadcast::class, ['record' => $draft->id])->assertOk()->assertSee('Новый раздел фраз уже в приложении!');
    Livewire::test(EditBroadcast::class, ['record' => $sent->id])->assertOk()->assertSee('Объявление уже запущено');
    $this->withSession(['2fa.web.passed_at' => now()->timestamp, '2fa.web.user_id' => $this->admin->id])->get('/admin/broadcasts/create')->assertOk();
});

it('does not count the recipients when the form renders', function (): void {
    BroadcastFixtures::learners(3);
    BroadcastFixtures::groups(2);
    $broadcast = BroadcastFixtures::broadcast(['to_groups' => true]);

    $queries = QueryLog::during(fn () => Livewire::test(EditBroadcast::class, ['record' => $broadcast->id]));

    expect(QueryLog::matching($queries, '/count\(\*\).*from "(learners|telegram_groups)"|from "(learners|telegram_groups)".*count/'))->toBe([]);
});

// --- the status page ---------------------------------------------------------------------------------------------------------

/** A launched announcement with deliveries of every kind: 4 learners, 3 groups, a test delivery that must not count. */
function statusBroadcast(array $attributes = []): Broadcast
{
    $broadcast = BroadcastFixtures::broadcast(['status' => BroadcastStatus::Sending, 'launched_at' => now()->subHour(), 'to_groups' => true, 'recipient_count' => 7, ...$attributes]);
    BroadcastDelivery::factory()->count(2)->sent()->create(['broadcast_id' => $broadcast->id]);
    BroadcastDelivery::factory()->create(['broadcast_id' => $broadcast->id, 'status' => BroadcastDeliveryStatus::Forbidden]);
    BroadcastDelivery::factory()->create(['broadcast_id' => $broadcast->id, 'status' => BroadcastDeliveryStatus::Pending]);
    BroadcastDelivery::factory()->toGroup()->sent()->create(['broadcast_id' => $broadcast->id]);
    BroadcastDelivery::factory()->toGroup()->create(['broadcast_id' => $broadcast->id, 'status' => BroadcastDeliveryStatus::Failed]);
    BroadcastDelivery::factory()->toGroup()->create(['broadcast_id' => $broadcast->id, 'status' => BroadcastDeliveryStatus::Sending]);
    BroadcastFixtures::tested($broadcast);

    return $broadcast;
}

it('shows the numbers of the learners and of the groups apart, without the test send, and refreshes itself while sending', function (): void {
    $broadcast = statusBroadcast();

    $page = Livewire::test(ViewBroadcast::class, ['record' => $broadcast->id]);
    $totals = $page->instance()->totals();

    expect($totals['learners']['recipients'])->toBe(4)
        ->and($totals['learners']['statuses'])->toMatchArray(['sent' => 2, 'forbidden' => 1, 'pending' => 1, 'failed' => 0])
        ->and($totals['groups']['recipients'])->toBe(3)
        ->and($totals['groups']['statuses'])->toMatchArray(['sent' => 1, 'failed' => 1, 'sending' => 1]);

    $page->assertSee('Ученики (личные сообщения)')
        ->assertSee('Группы с ботом')
        ->assertSee('Заблокировали бота')
        ->assertSee('Бот удалён из группы')
        ->assertSee('Рассылается')
        ->assertSeeHtml('wire:poll.10s')
        ->assertSee('Числа считаются на момент открытия страницы');

    // A finished one does not poll any more.
    $broadcast->forceFill(['status' => BroadcastStatus::Sent, 'finished_at' => now()])->save();
    Livewire::test(ViewBroadcast::class, ['record' => $broadcast->id])->assertDontSeeHtml('wire:poll');
});

it('words why a broadcast was stopped, from the audit', function (string $reason, ?string $text): void {
    $broadcast = statusBroadcast(['status' => BroadcastStatus::Cancelled, 'finished_at' => now()]);
    AuditLog::query()->create([
        'user_id' => null,
        'action' => BroadcastLauncher::AUDIT_CANCELLED,
        'entity_type' => Broadcast::class,
        'entity_id' => $broadcast->id,
        'meta' => $reason === 'admin' ? ['from' => 'sending'] : ['from' => 'sending', 'reason' => $reason],
    ]);

    Livewire::test(ViewBroadcast::class, ['record' => $broadcast->id])
        ->assertSee('Причина остановки')
        ->assertSee($text ?? 'Остановлено без указания причины.');
})->with([
    'an administrator' => ['admin', 'Остановлено администратором.'],
    'the picture vanished' => [BroadcastLaunchException::IMAGE_MISSING, 'Файл картинки пропал с сервера'],
    'the post was deleted' => [BroadcastLaunchException::SOURCE_MISSING, 'Пост удалён или ссылка на него неверна'],
    'the content is protected' => [BroadcastLaunchException::SOURCE_PROTECTED, 'В канале запрещено сохранение содержимого'],
    'the channel vanished' => [BroadcastLaunchException::SOURCE_UNAVAILABLE, 'Бот перестал видеть канал'],
    'the same refusal for everybody' => [BroadcastLaunchException::REPEATED_REFUSALS, 'Telegram отказывал в отправке каждого сообщения'],
    'the insert never finished' => [BroadcastSweeper::REASON_EXPIRED, 'список получателей так и не был составлен'],
    'a reason nobody worded' => ['something_new', null],
]);

it('shows the stop reason of a cancel by an administrator, and none for a running broadcast', function (): void {
    $broadcast = BroadcastFixtures::launched(1);
    Livewire::test(ViewBroadcast::class, ['record' => $broadcast->id])->assertDontSee('Причина остановки');

    app(BroadcastLauncher::class)->cancel($broadcast, $this->admin);
    Livewire::test(ViewBroadcast::class, ['record' => $broadcast->id])->assertSee('Причина остановки')->assertSee('Остановлено администратором.');
});

it('links the source post of a forward, absolute even when the link was typed without a scheme', function (): void {
    $forward = Broadcast::factory()->forward('https://t.me/muhrla_news/123')->create(['status' => BroadcastStatus::Sending, 'launched_at' => now(), 'recipient_count' => 0]);

    Livewire::test(ViewBroadcast::class, ['record' => $forward->id])
        ->assertSeeHtml('href="https://t.me/muhrla_news/123"')
        ->assertSee('Переслать пост канала');

    $bare = Broadcast::factory()->forward('t.me/muhrla_news/123')->create(['status' => BroadcastStatus::Sending, 'launched_at' => now(), 'recipient_count' => 0]);

    Livewire::test(ViewBroadcast::class, ['record' => $bare->id])
        ->assertSeeHtml('href="https://t.me/muhrla_news/123"')
        ->assertSee('t.me/muhrla_news/123');
});

it('shows the snapshot of the totals after the prune', function (): void {
    $broadcast = statusBroadcast(['status' => BroadcastStatus::Sent, 'finished_at' => now()->subDays(200)]);

    app(BroadcastPruner::class)->prune();

    expect(BroadcastDelivery::query()->where('broadcast_id', $broadcast->id)->count())->toBe(0);
    $page = Livewire::test(ViewBroadcast::class, ['record' => $broadcast->id]);
    expect($page->instance()->totals()['learners']['recipients'])->toBe(4)
        ->and($page->instance()->totals()['groups']['recipients'])->toBe(3);
    $page->assertSee('Итоги зафиксированы при очистке старых доставок');
});

it('shows the status page within the query budget, not growing with the deliveries', function (): void {
    $measure = function (int $learners) {
        $broadcast = BroadcastFixtures::broadcast(['status' => BroadcastStatus::Cancelled, 'launched_at' => now()->subHour(), 'finished_at' => now(), 'to_groups' => true, 'recipient_count' => $learners]);
        BroadcastDelivery::factory()->count($learners)->sent()->create(['broadcast_id' => $broadcast->id]);
        BroadcastDelivery::factory()->toGroup()->count(3)->sent()->create(['broadcast_id' => $broadcast->id]);
        Livewire::test(ViewBroadcast::class, ['record' => $broadcast->id]);
        app()->forgetScopedInstances();

        return QueryLog::during(fn () => Livewire::test(ViewBroadcast::class, ['record' => $broadcast->id]));
    };

    $few = $measure(5);
    $many = $measure(120);

    expect(count($few))->toBe(count($many))
        // The announcement, the grouped numbers, the audit of the stop.
        ->and(count($many))->toBe(3)
        ->and(QueryLog::matching($many, '/group by/i'))->toHaveCount(1)
        ->and(QueryLog::matching($many, '/"audit_logs"/'))->toHaveCount(1);
});
