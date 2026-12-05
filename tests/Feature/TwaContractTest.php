<?php

declare(strict_types=1);

/*
 * JSON contract of the TWA API (resources/twa/src/api/types.ts).
 * Exact key structure, no `data` envelope. If a test here fails, the TWA
 * client breaks — change the client and docs/04_API_AND_BOT.md together.
 */

use App\Domain\Billing\Enums\Plan;
use App\Domain\Billing\Enums\SubscriptionProvider;
use App\Domain\Billing\Services\CheckoutService;
use App\Domain\Billing\Services\EntitlementResolver;
use App\Domain\Billing\Services\PaymentApplier;
use App\Domain\Content\Services\CoursePublisher;
use App\Domain\Learning\DTO\ServedExamQuestion;
use App\Domain\Learning\Enums\RepetitionState;
use App\Domain\Learning\Services\ExamQuestionPersonalizer;
use App\Domain\Twa\Services\InitDataValidator;
use App\Domain\Twa\Services\JwtService;
use App\Http\Resources\ApiErrorResource;
use App\Http\Resources\Twa\ExamQuestionResource;
use App\Models\Assignment;
use App\Models\Challenge;
use App\Models\Course;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\Friendship;
use App\Models\GameProfile;
use App\Models\GameWallet;
use App\Models\LeagueGroup;
use App\Models\LeagueMember;
use App\Models\LeagueWeek;
use App\Models\Learner;
use App\Models\LearnerDailyStats;
use App\Models\Lesson;
use App\Models\Lexeme;
use App\Models\Offer;
use App\Models\Organization;
use App\Models\Referral;
use App\Models\Stage;
use App\Models\Subscription;
use App\Models\TelegramGroup;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\Word;
use App\Models\WordRepetition;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\Support\FakeBillingProvider;
use Tests\Support\Practice\PracticeKit;

uses(RefreshDatabase::class);

const CONTRACT_PROGRESS = ['done', 'total'];
const CONTRACT_GOAL = ['target', 'done', 'met'];
const CONTRACT_STREAK = ['current', 'best', 'met_today', 'at_risk', 'freezes', 'frozen_yesterday', 'held_by'];
// `/today` only (docs/40 §2.5): the local week, Monday to Sunday, and the last loss of the series; `/finish` keeps CONTRACT_STREAK.
const CONTRACT_STREAK_TODAY = [...CONTRACT_STREAK, 'week' => ['*' => ['date', 'held_by', 'is_today']], 'lost'];

/** The practice card of «Today» (docs/04 A.2a): the flags of `/me.practice` without its limits. */
/** The round of hard words (docs/06 §14): the block of `GET /today.hard_round` and of `/finish.hard_round_offer`. */
const CONTRACT_HARD_ROUND = ['available', 'reason', 'words', 'open_session_id', 'resets_at'];
const CONTRACT_PRACTICE_TODAY = ['available', 'pro_required', 'modes', 'battle', 'pro_promise'];
const CONTRACT_PROMPT = ['type', 'front', 'masked_example', 'options', 'answer_length'];
// The method (docs/06 §12): `is_leech`, `is_hard`, `hook`, `note`, `confused_with` were added to the card (fields only ever added).
const CONTRACT_CARD = ['word_id', 'word', 'translation', 'translation_fallback', 'example', 'example_translation', 'example_audio_url', 'transcription', 'audio_url', 'card_kind', 'serve_token', 'prompt' => CONTRACT_PROMPT, 'is_leech', 'is_hard', 'hook', 'note', 'confused_with', 'phrase', 'memory' => ['strength', 'stage', 'next_in_days']];
const CONTRACT_EXAM_QUESTION = ['question_index', 'word_id', 'word', 'options', 'seconds_left'];
const CONTRACT_FORBIDDEN_EXAM_KEYS = ['correct_index', 'correct_translation', 'canonical_index'];
// The block `practice` of GET /me and of every answer with the refreshed profile (docs/16 §3.3).
const CONTRACT_PRACTICE_ME = ['available', 'pro_required', 'modes', 'battle', 'pro_promise', 'limits'];
// The block `game` of GET /me and of every answer with the refreshed profile (docs/04 A.2, docs/18 §12.8).
const CONTRACT_GAME_ME = ['available', 'limits', 'pro_promise', 'coins', 'tickets'];

function contractHeaders(Learner $learner): array
{
    $token = app(JwtService::class)->issue($learner->id)['token'];

    return ['Authorization' => 'Bearer '.$token];
}

/**
 * @return array{learner: Learner, group: TelegramGroup, lesson: Lesson, session: TrainingSession}
 */
function contractTraining(int $words = 3): array
{
    $group = TelegramGroup::factory()->create(['status' => 'active']);
    $learner = Learner::factory()->memberOf($group)->create();
    $lesson = Lesson::factory()->for(Stage::factory()->create())->create();
    Word::factory()->count($words)->for($lesson)->create();
    $session = TrainingSession::factory()->create([
        'telegram_group_id' => $group->id,
        'lesson_id' => $lesson->id,
        'started_by_user_id' => User::factory()->create()->id,
        'status' => 'open',
    ]);

    return compact('learner', 'group', 'lesson', 'session');
}

/**
 * @return array{learner: Learner, group: TelegramGroup, session: ExamSession}
 */
function contractExam(int $questions = 4): array
{
    $group = TelegramGroup::factory()->create(['status' => 'active']);
    $session = ExamSession::factory()->withQuestions($questions)->create([
        'telegram_group_id' => $group->id,
        'started_at' => now()->subMinute(),
        'ends_at' => now()->addMinutes(5),
    ]);
    $learner = Learner::factory()->memberOf($group)->create();

    return compact('learner', 'group', 'session');
}

// --- auth / me ------------------------------------------------------------

it('POST /auth keeps its exact JSON shape', function (): void {
    Config::set('telegram.bot_token', 'test-bot-token-1234567890');
    Learner::factory()->create(['telegram_user_id' => 777]);

    $initData = InitDataValidator::sign('test-bot-token-1234567890', [
        'user' => json_encode(['id' => 777, 'first_name' => 'Alex']),
        'auth_date' => (string) time(),
    ]);

    $response = $this->postJson('/api/twa/auth', ['init_data' => $initData])
        ->assertOk()
        ->assertExactJsonStructure([
            'token',
            'expires_in',
            'learner' => ['id', 'first_name', 'display_name', 'locale', 'onboarding_completed', 'onboarding' => ['completed', 'step']],
            'account_restored',
            // The share of opens that report their timing marks (docs/04 A.21).
            'client_timing' => ['sample_percent'],
            // What is switched on for the app (docs/04 A.1).
            'features' => ['cup'],
        ]);

    expect($response->json('expires_in'))->toBeInt()
        ->and($response->json('features.cup'))->toBeBool()
        ->and($response->json('client_timing.sample_percent'))->toBeInt()
        ->and($response->json('account_restored'))->toBeNull()
        ->and($response->json('learner.onboarding_completed'))->toBeFalse()
        // docs/40 §2.1: the name of the onboarding of the Mini App and where it resumes (null - the welcome screen).
        ->and($response->json('learner.display_name'))->toBeNull()
        ->and($response->json('learner.onboarding'))->toBe(['completed' => false, 'step' => null]);
});

it('POST /auth tells the app whether the cup is on: off - false, pilot and all - true', function (string $access, bool $expected): void {
    Config::set('telegram.bot_token', 'test-bot-token-1234567890');
    Config::set('cup.access', $access);
    Learner::factory()->create(['telegram_user_id' => 777]);

    $initData = InitDataValidator::sign('test-bot-token-1234567890', [
        'user' => json_encode(['id' => 777, 'first_name' => 'Alex']),
        'auth_date' => (string) time(),
    ]);

    $this->postJson('/api/twa/auth', ['init_data' => $initData])
        ->assertOk()
        ->assertJsonPath('features.cup', $expected);
})->with([
    'off' => ['off', false],
    'pilot' => ['pilot', true],
    'all' => ['all', true],
]);

it('GET /me keeps its exact JSON shape', function (): void {
    $s = contractTraining();
    // The shipped default is `all` (docs/16 §3.3); this test pins the block of a closed practice, the open one is read in the test below.
    config(['practice.access' => 'off', 'practice.battle.enabled' => true, 'practice.modes.pairs_timed' => true, 'game.access' => 'off']); // the battle is off by default: pinned on to see the flag; the game block of a closed game

    $response = $this->withHeaders(contractHeaders($s['learner']))
        ->getJson('/api/twa/me')
        ->assertOk()
        ->assertExactJsonStructure([
            'learner' => ['id', 'first_name', 'display_name', 'username', 'locale', 'onboarding_completed', 'onboarding' => ['completed', 'step'], 'pro_emoji'],
            'groups' => [['id', 'title']],
            'stats' => ['words_learned', 'words_due_today'],
            'entitlement' => ['plan', 'source', 'until', 'new_words_per_day', 'renewal', 'lapsed'],
            'paywall' => ['mode', 'contact'],
            'settings' => [
                'interface_locale', 'timezone', 'reminder_time', 'daily_goal', 'goal', 'level', 'leagues_opt_out', 'timezone_change_available_at', 'timezone_undo_available_until', 'active_course',
                'exercises' => ['meaning', 'reverse', 'audio', 'spelling', 'gap_fill'],
                'scheduler', 'retention_mode',
                // The region (docs/35 §2.3) and the emoji of Pro (docs/31 §5а), release 1.
                'region_code', 'region_change_available_at', 'region_undo_available_until', 'region_prompt', 'pro_emoji_choice',
                'options' => [
                    'locales' => ['*' => ['id', 'label']],
                    'reminder_times',
                    'daily_goals',
                    'daily_goal_max',
                    'retention_modes',
                    'regions' => ['*' => ['code', 'name']],
                    'pro_emojis' => ['*' => ['code', 'emoji']],
                    'pro_emoji_locked',
                ],
            ],
            'practice' => CONTRACT_PRACTICE_ME,
            'game' => CONTRACT_GAME_ME,
        ]);

    expect($response->json('stats'))->toBe(['words_learned' => 0, 'words_due_today' => 0])
        ->and($response->json('groups.0.id'))->toBe($s['group']->id)
        ->and($response->json('learner.id'))->toBe($s['learner']->id)
        // The block is always there; `PRACTICE_ACCESS=off` closes it (docs/16 §3.3).
        ->and($response->json('practice'))->toBe(['available' => false, 'pro_required' => false, 'modes' => ['pairs', 'collocation', 'sentence', 'dictation', 'pairs_timed', 'word_form', 'error_hunt'], 'battle' => true, 'pro_promise' => 'none', 'limits' => null])
        // ... and so is `GAME_ACCESS` (docs/18 §12.7.4): closed, nothing to promise, nothing counted.
        ->and($response->json('game'))->toBe(['available' => false, 'limits' => null, 'pro_promise' => 'none', 'coins' => 0, 'tickets' => 0]);
});

it('GET /me carries the block `game` with the coins and the tickets once the game is open to the learner', function (): void {
    $s = contractTraining();
    config(['game.access' => 'all']);

    $this->withHeaders(contractHeaders($s['learner']))->getJson('/api/twa/me')->assertOk()
        ->assertJsonPath('game.available', true)
        ->assertJsonPath('game.pro_promise', 'full')
        ->assertJsonPath('game.coins', 0)
        ->assertJsonPath('game.tickets', 0)
        // The Free limits of the day (docs/18 §12.7.2, docs/04 A.2): the shipped limits, nothing used.
        ->assertJsonPath('game.limits.runs.limit', 1)
        ->assertJsonPath('game.limits.runs.used', 0)
        ->assertJsonPath('game.limits.tickets', ['balance' => 0, 'max' => 10])
        ->assertJsonPath('game.limits.boss_stages', 1);

    GameWallet::factory()->withBalance(35)->create(['learner_id' => $s['learner']->id]);
    GameProfile::factory()->withTickets(2)->create(['learner_id' => $s['learner']->id]);

    $response = $this->withHeaders(contractHeaders($s['learner']))->getJson('/api/twa/me')->assertOk()
        ->assertJsonPath('game.coins', 35)
        ->assertJsonPath('game.tickets', 2)
        ->assertJsonPath('game.limits.tickets', ['balance' => 2, 'max' => 10]);
    expect(array_keys($response->json('game')))->toBe(CONTRACT_GAME_ME)
        ->and(array_keys($response->json('game.limits')))->toBe(['runs', 'tickets', 'boosters', 'boss_stages']);

    // Pro: `null` where Pro has no limit; the game stays open and the tickets are kept (docs/18 §12.7.2).
    PracticeKit::pro($s['learner']);
    $this->withHeaders(contractHeaders($s['learner']))->getJson('/api/twa/me')->assertOk()
        ->assertJsonPath('game.limits.runs', null)
        ->assertJsonPath('game.limits.boss_stages', null)
        ->assertJsonPath('game.limits.boosters.limit', 5)
        ->assertJsonPath('game.tickets', 2);
});

it('GET /today keeps its exact JSON shape, with and without an active course', function (): void {
    // The shipped practice switches (a local .env may differ): open to everybody, every mode on, the battles off.
    Config::set('practice.access', 'all');
    Config::set('practice.plan', 'all');
    Config::set('practice.battle.enabled', false);
    Config::set('billing.plans.free.limits.new_words_per_day', 10);
    foreach (['pairs', 'collocation', 'sentence', 'dictation', 'pairs_timed'] as $mode) {
        Config::set("practice.modes.{$mode}", true);
    }
    $lesson = Lesson::factory()->for(Stage::factory()->for(Course::factory()->published())->create(['number' => 1]))->create(['number' => 1]);
    Word::factory()->for($lesson)->create();
    $learner = Learner::factory()->onboarded()->create(['active_course_id' => $lesson->stage?->course_id]);
    TrainingSession::factory()->personal($learner, 'daily_review')->create();

    $response = $this->withHeaders(contractHeaders($learner))
        ->getJson('/api/twa/today')
        ->assertOk()
        ->assertExactJsonStructure([
            'due_count',
            'new_words_remaining',
            'goal' => CONTRACT_GOAL,
            'streak' => CONTRACT_STREAK_TODAY,
            'active_course' => [
                'id', 'slug', 'title', 'section',
                'progress' => ['learned', 'total'],
                'next_lesson' => ['id', 'stage', 'lesson', 'title', 'words_left'],
                'readiness' => [
                    'level_label', 'percent',
                    'words' => ['total', 'learned', 'mastered', 'in_progress', 'not_started'],
                    'quiz' => ['enabled', 'week_start', 'this_week'],
                ],
            ],
            'open_session_id',
            'entitlement' => ['plan', 'source', 'until', 'lapsed'],
            'onboarding_completed',
            'league',
            'timezone',
            'game' => ['available', 'daily_available', 'active_run', 'class_caravan'],
            'practice' => CONTRACT_PRACTICE_TODAY,
            'hard_round' => CONTRACT_HARD_ROUND,
            'assignments_possible',
            // The plan of the day (docs/04 A.2a, docs/31 §5б): `training` / `game` are objects or null.
            'plan' => ['step', 'done', 'lesson' => ['done', 'lesson_id', 'next_lesson_id', 'words_left'], 'training', 'game'],
        ]);

    expect($response->json('due_count'))->toBeInt()
        // no group of a center: `GET /assignments` is surely empty, the TWA does not ask it
        ->and($response->json('assignments_possible'))->toBeFalse()
        ->and($response->json('new_words_remaining'))->toBe(10)
        ->and($response->json('open_session_id'))->toBeInt()
        ->and($response->json('onboarding_completed'))->toBeTrue()
        ->and($response->json('entitlement'))->toBe(['plan' => 'free', 'source' => 'free', 'until' => null, 'lapsed' => null])
        // the IANA id of the learner's zone: the TWA dates the header of the screen by it
        ->and($response->json('timezone'))->toBe($learner->timezone)
        // the practice card: the flags of `/me.practice` (practice open to everybody, battles off - pinned above), no limits here
        ->and($response->json('practice'))->toBe(['available' => true, 'pro_required' => false, 'modes' => ['pairs', 'collocation', 'sentence', 'dictation', 'pairs_timed', 'word_form', 'error_hunt'], 'battle' => false, 'pro_promise' => 'solo']);

    $bare = Learner::factory()->create();
    $this->withHeaders(contractHeaders($bare))
        ->getJson('/api/twa/today')
        ->assertOk()
        ->assertExactJsonStructure([
            'due_count', 'new_words_remaining', 'goal' => CONTRACT_GOAL, 'streak' => CONTRACT_STREAK_TODAY,
            'active_course', 'open_session_id', 'entitlement' => ['plan', 'source', 'until', 'lapsed'], 'onboarding_completed', 'league', 'timezone', 'game' => ['available', 'daily_available', 'active_run', 'class_caravan'],
            'practice' => CONTRACT_PRACTICE_TODAY,
            'hard_round' => CONTRACT_HARD_ROUND,
            'assignments_possible',
            'plan' => ['step', 'done', 'lesson' => ['done', 'lesson_id', 'next_lesson_id', 'words_left'], 'training', 'game'],
        ])
        ->assertJsonPath('active_course', null)
        ->assertJsonPath('open_session_id', null)
        ->assertJsonPath('timezone', $bare->timezone);
});

it('GET /me reports the Free entitlement and a paywall without contact while BILLING_SUPPORT_CONTACT is empty', function (): void {
    Config::set('billing.paywall.contact', '');
    Config::set('billing.plans.free.limits.new_words_per_day', 10);
    $s = contractTraining();

    $this->withHeaders(contractHeaders($s['learner']))
        ->getJson('/api/twa/me')
        ->assertOk()
        ->assertJsonPath('entitlement', ['plan' => 'free', 'source' => 'free', 'until' => null, 'new_words_per_day' => 10, 'renewal' => null, 'lapsed' => null])
        ->assertJsonPath('paywall', ['mode' => 'coming_soon', 'contact' => null]);
});

it('GET /me reports Pro with its end (ISO 8601) and the configured contact', function (): void {
    Config::set('billing.paywall.contact', '@lexiflow_support');
    $s = contractTraining();
    $until = now()->addDays(10)->startOfSecond();
    Subscription::factory()->create([
        'subscriber_id' => $s['learner']->id,
        'provider' => 'promo',
        'current_period_ends_at' => $until,
    ]);

    $response = $this->withHeaders(contractHeaders($s['learner']))
        ->getJson('/api/twa/me')
        ->assertOk()
        ->assertJsonPath('entitlement.plan', 'pro')
        ->assertJsonPath('entitlement.source', 'subscription')
        ->assertJsonPath('entitlement.new_words_per_day', null)
        ->assertJsonPath('paywall', ['mode' => 'coming_soon', 'contact' => '@lexiflow_support']);

    expect(CarbonImmutable::parse((string) $response->json('entitlement.until'))->equalTo($until))->toBeTrue();
});

it('GET /me counts due graduated cards and abandoned (re)learning cards as due today', function (): void {
    $s = contractTraining(0);
    $words = Word::factory()->count(7)->for($s['lesson'])->create();
    $make = fn (Word $w, RepetitionState $state, int $reps, string $due) => WordRepetition::factory()->create([
        'learner_id' => $s['learner']->id,
        'word_id' => $w->id,
        'state' => $state->value,
        'repetitions' => $reps,
        'next_review_at' => match ($due) {
            'past' => now()->subHour(),
            'abandoned' => now()->subHours(13),
            default => now()->addDays(2),
        },
    ]);

    $make($words[0], RepetitionState::Review, 3, 'past');           // due review
    $make($words[1], RepetitionState::Review, 3, 'future');         // not yet due
    $make($words[2], RepetitionState::New, 0, 'past');              // just-shown new card
    $make($words[3], RepetitionState::Learning, 0, 'past');         // minute step elapsed an hour ago (session may still be on)
    $make($words[4], RepetitionState::Relearning, 1, 'past');       // lapsed, relearning, fresh
    $make($words[5], RepetitionState::Relearning, 0, 'abandoned');  // lapsed and left for > abandoned_after_hours
    $make($words[6], RepetitionState::New, 0, 'abandoned');         // shown long ago, never answered: not "to review"

    $this->withHeaders(contractHeaders($s['learner']))
        ->getJson('/api/twa/me')
        ->assertOk()
        ->assertJsonPath('stats.words_due_today', 2)
        ->assertJsonPath('stats.words_learned', 3);
});

// --- billing (docs/04 A.8) -------------------------------------------------

const CONTRACT_SUBSCRIPTION_SUMMARY = ['status', 'provider', 'plan', 'ends_at', 'auto_renew', 'can_cancel', 'can_resume', 'perpetual'];
const CONTRACT_RENEWAL = ['auto', 'provider', 'ends_at', 'reminder_sent'];

it('GET /billing/catalog keeps its exact JSON shape', function (): void {
    FakeBillingProvider::register(SubscriptionProvider::TelegramStars);
    $s = contractTraining();

    $this->withHeaders(contractHeaders($s['learner']))
        ->getJson('/api/twa/billing/catalog')
        ->assertOk()
        ->assertExactJsonStructure([
            'items' => ['*' => ['plan', 'tier', 'period', 'days', 'prices' => ['XTR'], 'list_prices' => ['XTR'], 'saving_pct']],
            'providers',
            'offer',
            'subscription',
        ]);
});

it('GET /billing/catalog carries the open offer with its period and the discounted prices', function (): void {
    FakeBillingProvider::register(SubscriptionProvider::TelegramStars);
    $s = contractTraining();
    Offer::factory()->create(['learner_id' => $s['learner']->id, 'discount_pct' => 30, 'period' => 'month']);

    $this->withHeaders(contractHeaders($s['learner']))
        ->getJson('/api/twa/billing/catalog')
        ->assertOk()
        ->assertExactJsonStructure([
            'items' => ['*' => ['plan', 'tier', 'period', 'days', 'prices' => ['XTR'], 'list_prices' => ['XTR'], 'saving_pct']],
            'providers',
            'offer' => ['kind', 'discount_pct', 'period', 'expires_at'],
            'subscription',
        ])
        ->assertJsonPath('offer.period', 'month')
        ->assertJsonPath('items.0.prices.XTR', 105)
        ->assertJsonPath('items.0.list_prices.XTR', 150);
});

it('POST /billing/checkout and GET /billing/orders/{token} keep their exact JSON shape; paid orders carry the subscription summary', function (): void {
    $stars = FakeBillingProvider::register(SubscriptionProvider::TelegramStars);
    $s = contractTraining();

    $token = (string) $this->withHeaders(contractHeaders($s['learner']))
        ->postJson('/api/twa/billing/checkout', ['plan' => 'pro', 'period' => 'month', 'provider' => 'telegram_stars'])
        ->assertCreated()
        ->assertExactJsonStructure(['order' => ['id', 'token', 'status', 'amount', 'currency', 'expires_at'], 'checkout' => ['url', 'kind']])
        ->json('order.token');

    $this->withHeaders(contractHeaders($s['learner']))
        ->getJson("/api/twa/billing/orders/{$token}")
        ->assertOk()
        ->assertExactJsonStructure(['status', 'paid_at', 'reason', 'replaced_by', 'subscription']);

    $order = app(CheckoutService::class)->findByToken($token);
    app(PaymentApplier::class)->applyCharge($stars->emitCharge($order));

    $this->withHeaders(contractHeaders($s['learner']))
        ->getJson("/api/twa/billing/orders/{$token}")
        ->assertOk()
        ->assertExactJsonStructure(['status', 'paid_at', 'reason', 'replaced_by', 'subscription' => CONTRACT_SUBSCRIPTION_SUMMARY]);
});

it('GET /me and the cancel / resume answers carry entitlement.renewal for a paying learner', function (): void {
    $stars = FakeBillingProvider::register(SubscriptionProvider::TelegramStars);
    $s = contractTraining();
    $order = app(CheckoutService::class)->create($s['learner'], Plan::Pro, 'month', SubscriptionProvider::TelegramStars, null, 'twa');
    app(PaymentApplier::class)->applyCharge($stars->emitCharge($order));

    $me = [
        'learner' => ['id', 'first_name', 'display_name', 'username', 'locale', 'onboarding_completed', 'onboarding' => ['completed', 'step'], 'pro_emoji'],
        'groups' => [['id', 'title']],
        'stats' => ['words_learned', 'words_due_today'],
        'entitlement' => ['plan', 'source', 'until', 'new_words_per_day', 'renewal' => CONTRACT_RENEWAL, 'lapsed'],
        'paywall' => ['mode', 'contact'],
        'settings' => [
            'interface_locale', 'timezone', 'reminder_time', 'daily_goal', 'goal', 'level', 'leagues_opt_out', 'timezone_change_available_at', 'timezone_undo_available_until', 'active_course',
            'exercises' => ['meaning', 'reverse', 'audio', 'spelling', 'gap_fill'],
            'scheduler', 'retention_mode',
            'region_code', 'region_change_available_at', 'region_undo_available_until', 'region_prompt', 'pro_emoji_choice',
            'options' => ['locales' => ['*' => ['id', 'label']], 'reminder_times', 'daily_goals', 'daily_goal_max', 'retention_modes', 'regions' => ['*' => ['code', 'name']], 'pro_emojis' => ['*' => ['code', 'emoji']], 'pro_emoji_locked'],
        ],
        'practice' => CONTRACT_PRACTICE_ME,
        'game' => CONTRACT_GAME_ME,
    ];

    $this->withHeaders(contractHeaders($s['learner']))->getJson('/api/twa/me')->assertOk()->assertExactJsonStructure($me);
    $this->withHeaders(contractHeaders($s['learner']))->postJson('/api/twa/billing/subscription/cancel')->assertOk()->assertExactJsonStructure($me);
    $this->withHeaders(contractHeaders($s['learner']))->postJson('/api/twa/billing/subscription/resume')->assertOk()->assertExactJsonStructure($me);
});

it('billing errors use the ApiErrorResource envelope', function (): void {
    $s = contractTraining();

    $this->withHeaders(contractHeaders($s['learner']))
        ->getJson('/api/twa/billing/orders/nope')
        ->assertNotFound()
        ->assertExactJsonStructure(['error' => ['code', 'message']]);

    $this->withHeaders(contractHeaders($s['learner']))
        ->postJson('/api/twa/billing/subscription/cancel')
        ->assertStatus(409)
        ->assertExactJsonStructure(['error' => ['code', 'message']]);
});

// --- courses --------------------------------------------------------------

const CONTRACT_QUOTA = ['new_words_remaining'];

const CONTRACT_COURSE = ['slug', 'title', 'description', 'level', 'exam_tag', 'section', 'words_count', 'stages_count', 'is_featured', 'is_active', 'progress' => CONTRACT_PROGRESS];

/** @return array{learner: Learner, course: Course} */
function contractCourse(): array
{
    $course = Course::factory()->published()->create(['slug' => 'contract-course', 'level' => 'A2', 'description' => ['ru' => 'Описание']]);
    $stage = Stage::factory()->create(['course_id' => $course->id]);
    Word::factory()->count(2)->for(Lesson::factory()->for($stage)->create())->create();
    app(CoursePublisher::class)->recount($course); // the catalog reads the course counter, as after any import

    return ['learner' => Learner::factory()->create(), 'course' => $course];
}

it('GET /courses keeps its exact JSON shape', function (): void {
    $s = contractCourse();

    $response = $this->withHeaders(contractHeaders($s['learner']))
        ->getJson('/api/twa/courses')
        ->assertOk()
        ->assertExactJsonStructure(['courses' => [CONTRACT_COURSE]]);

    expect($response->json('courses.0'))->toMatchArray([
        'slug' => 'contract-course',
        'title' => $s['course']->title['ru'],
        'description' => 'Описание',
        'level' => 'A2',
        'exam_tag' => null,
        'section' => 'courses',
        'stages_count' => 1, // docs/40 §2.1: the modules, counted in the cached catalog
        'is_active' => false,
        'progress' => ['done' => 0, 'total' => 2],
    ]);
});

it('GET /courses/{slug} keeps its exact JSON shape', function (): void {
    $s = contractCourse();

    $this->withHeaders(contractHeaders($s['learner']))
        ->getJson('/api/twa/courses/contract-course')
        ->assertOk()
        ->assertExactJsonStructure([
            'slug', 'title', 'description', 'level', 'exam_tag', 'section', 'words_count', 'is_active',
            'progress' => CONTRACT_PROGRESS,
            'stages' => [[
                'number', 'title', 'progress' => CONTRACT_PROGRESS,
                'lessons' => [['id', 'number', 'title', 'progress' => CONTRACT_PROGRESS]],
            ]],
        ]);
});

it('GET /courses/{slug} keeps the shape for a module without a name: `title` is present and null', function (): void {
    $s = contractCourse();
    Stage::query()->where('course_id', $s['course']->id)->update(['title' => null]);

    $response = $this->withHeaders(contractHeaders($s['learner']))
        ->getJson('/api/twa/courses/contract-course')
        ->assertOk()
        ->assertExactJsonStructure([
            'slug', 'title', 'description', 'level', 'exam_tag', 'section', 'words_count', 'is_active',
            'progress' => CONTRACT_PROGRESS,
            'stages' => [[
                'number', 'title', 'progress' => CONTRACT_PROGRESS,
                'lessons' => [['id', 'number', 'title', 'progress' => CONTRACT_PROGRESS]],
            ]],
        ]);

    expect($response->json('stages.0'))->toHaveKey('title')
        ->and($response->json('stages.0.title'))->toBeNull();
});

it('POST /me/course keeps its exact JSON shape (a course row) and 404 error envelope', function (): void {
    $s = contractCourse();
    $headers = contractHeaders($s['learner']);

    $this->withHeaders($headers)
        ->postJson('/api/twa/me/course', ['slug' => 'contract-course'])
        ->assertOk()
        ->assertExactJsonStructure(CONTRACT_COURSE)
        ->assertJsonPath('is_active', true);

    $this->withHeaders($headers)
        ->postJson('/api/twa/me/course', ['slug' => 'missing'])
        ->assertNotFound()
        ->assertExactJsonStructure(['error' => ['code', 'message']]);
});

// --- training -------------------------------------------------------------

it('POST /training/start keeps its exact JSON shape', function (): void {
    $s = contractTraining();

    $this->withHeaders(contractHeaders($s['learner']))
        ->postJson("/api/twa/training/sessions/{$s['session']->id}/start")
        ->assertOk()
        ->assertExactJsonStructure([
            'session_id',
            'mode',
            'started_at',
            'lesson' => ['stage', 'lesson', 'title'],
            'total_words',
            'card' => CONTRACT_CARD,
            'progress' => CONTRACT_PROGRESS,
            'done_reason',
            'can_continue',
            'quota' => CONTRACT_QUOTA,
        ])
        ->assertJsonPath('mode', 'group_lesson')
        ->assertJsonPath('card.card_kind', 'new')
        ->assertJsonPath('done_reason', null);
});

it('POST /training/sessions keeps its exact JSON shape, for a lesson and for a daily review', function (): void {
    $course = Course::factory()->published()->create();
    $lesson = Lesson::factory()->for(Stage::factory()->create(['course_id' => $course->id]))->create();
    Word::factory()->count(2)->for($lesson)->create();
    $learner = Learner::factory()->create(['active_course_id' => $course->id]);
    $headers = contractHeaders($learner);

    $this->withHeaders($headers)
        ->postJson('/api/twa/training/sessions', ['mode' => 'lesson', 'lesson_id' => $lesson->id, 'source' => 'picker'])
        ->assertOk()
        ->assertExactJsonStructure([
            'session_id',
            'mode',
            'started_at',
            'lesson' => ['stage', 'lesson', 'title'],
            'total_words',
            'card' => CONTRACT_CARD,
            'progress' => CONTRACT_PROGRESS,
            'done_reason',
            'can_continue',
            'quota' => CONTRACT_QUOTA,
        ]);

    $daily = $this->withHeaders($headers)
        ->postJson('/api/twa/training/sessions', ['mode' => 'daily_review'])
        ->assertOk()
        ->assertExactJsonStructure([
            'session_id',
            'mode',
            'started_at',
            'lesson',
            'total_words',
            'card' => CONTRACT_CARD,
            'progress' => CONTRACT_PROGRESS,
            'done_reason',
            'can_continue',
            'quota' => CONTRACT_QUOTA,
        ])
        ->assertJsonPath('lesson', null);

    // `started_at`: the server's start of the session, ISO-8601 in UTC - the same string on a repeat (the session is reused).
    $started = TrainingSession::query()->findOrFail((int) $daily->json('session_id'))->started_at;
    expect($daily->json('started_at'))->toBe(CarbonImmutable::instance($started)->utc()->toIso8601String())->toEndWith('+00:00');
    $this->withHeaders($headers)->postJson('/api/twa/training/sessions', ['mode' => 'daily_review'])->assertOk()->assertJsonPath('started_at', $daily->json('started_at'));

    $this->withHeaders($headers)
        ->postJson('/api/twa/training/sessions', ['mode' => 'lesson'])
        ->assertStatus(422)
        ->assertExactJsonStructure(['error' => ['code', 'message']]);
});

it('POST /training/finish keeps its exact JSON shape', function (): void {
    $learner = Learner::factory()->create();
    $session = TrainingSession::factory()->personal($learner, 'daily_review')->create();

    $response = $this->withHeaders(contractHeaders($learner))
        ->postJson("/api/twa/training/sessions/{$session->id}/finish")
        ->assertOk()
        ->assertExactJsonStructure([
            'started_at',
            'reviewed', 'correct', 'new_words',
            'stages' => ['graduated', 'promoted', 'mastered'],
            'goal' => CONTRACT_GOAL,
            'streak' => CONTRACT_STREAK,
            'practice_entry',
            'league_points',
            'hard_round',
            'corrected',
            'hard_round_offer' => CONTRACT_HARD_ROUND,
            'lesson_review', // the review of a lesson only (docs/06 §15), null otherwise
        ]);

    // When the session began, server time in UTC (ISO-8601): the summary screen measures "earned in this session" by it.
    expect($response->json('started_at'))->toBe(CarbonImmutable::instance($session->started_at)->utc()->toIso8601String())
        ->and($response->json('started_at'))->toEndWith('+00:00')
        ->and($response->json('reviewed'))->toBeInt()
        ->and($response->json('correct'))->toBeInt()
        ->and($response->json('new_words'))->toBeInt()
        ->and($response->json('league_points'))->toBe(0)
        ->and($response->json('goal.target'))->toBeInt()
        ->and($response->json('goal.met'))->toBeBool()
        ->and($response->json('streak.at_risk'))->toBeBool()
        // The key is always there; `null` while the practice is closed to the learner or the session has no place to lead to (docs/16 §11.1).
        ->and($response->json('practice_entry'))->toBeNull()
        // The corrected mistake of a round of hard words (docs/06 §14): the key is always there, null in every other mode.
        ->and($response->json('corrected'))->toBeNull();
});

it('POST /training/finish carries the practice entry {course, lesson_id} of a lesson and of a daily review', function (): void {
    config(['practice.access' => 'all', 'practice.plan' => 'all']);
    $course = Course::factory()->published()->create(['slug' => 'english-a1']);
    $lesson = Lesson::factory()->for(Stage::factory()->create(['course_id' => $course->id, 'number' => 2]))->create(['number' => 4]);
    $learner = Learner::factory()->create();
    $lessonSession = TrainingSession::factory()->personal($learner, 'lesson')->create(['lesson_id' => $lesson->id]);
    $reviewSession = TrainingSession::factory()->personal($learner, 'daily_review')->create(['course_id' => $course->id]);
    $headers = contractHeaders($learner);

    $forLesson = $this->withHeaders($headers)->postJson("/api/twa/training/sessions/{$lessonSession->id}/finish")
        ->assertOk()
        ->assertExactJsonStructure(['started_at', 'reviewed', 'correct', 'new_words', 'stages' => ['graduated', 'promoted', 'mastered'], 'goal' => CONTRACT_GOAL, 'streak' => CONTRACT_STREAK, 'practice_entry' => ['course', 'lesson_id'], 'league_points', 'hard_round', 'corrected', 'hard_round_offer' => CONTRACT_HARD_ROUND, 'lesson_review']);
    $forReview = $this->withHeaders($headers)->postJson("/api/twa/training/sessions/{$reviewSession->id}/finish")
        ->assertOk()
        ->assertExactJsonStructure(['started_at', 'reviewed', 'correct', 'new_words', 'stages' => ['graduated', 'promoted', 'mastered'], 'goal' => CONTRACT_GOAL, 'streak' => CONTRACT_STREAK, 'practice_entry' => ['course', 'lesson_id'], 'league_points', 'hard_round', 'corrected', 'hard_round_offer' => CONTRACT_HARD_ROUND, 'lesson_review']);

    // A lesson leads to its lesson (an id), a daily review to the course (null instead of the lesson).
    expect($forLesson->json('practice_entry'))->toBe(['course' => 'english-a1', 'lesson_id' => $lesson->id])
        ->and($forReview->json('practice_entry'))->toBe(['course' => 'english-a1', 'lesson_id' => null]);
});

it('GET /training/next keeps its exact JSON shape, with and without a card', function (): void {
    $s = contractTraining(1);
    $headers = contractHeaders($s['learner']);

    $this->withHeaders($headers)
        ->getJson("/api/twa/training/sessions/{$s['session']->id}/next")
        ->assertOk()
        ->assertExactJsonStructure(['card' => CONTRACT_CARD, 'progress' => CONTRACT_PROGRESS, 'done_reason', 'can_continue', 'quota' => CONTRACT_QUOTA]);

    // Pretend the only card was already graduated and is not due: nothing to show.
    WordRepetition::query()->where('learner_id', $s['learner']->id)->update([
        'state' => RepetitionState::Review->value,
        'repetitions' => 1,
        'next_review_at' => now()->addDays(3),
    ]);

    $response = $this->withHeaders($headers)
        ->getJson("/api/twa/training/sessions/{$s['session']->id}/next")
        ->assertOk()
        ->assertExactJsonStructure(['card', 'progress' => CONTRACT_PROGRESS, 'done_reason', 'can_continue', 'quota' => CONTRACT_QUOTA]);

    expect($response->json('card'))->toBeNull()
        ->and($response->json('done_reason'))->toBe('lesson_complete');
});

it('POST /training/review keeps its exact JSON shape', function (): void {
    $s = contractTraining();
    $headers = contractHeaders($s['learner']);

    $card = $this->withHeaders($headers)
        ->getJson("/api/twa/training/sessions/{$s['session']->id}/next")
        ->json('card');

    $response = $this->withHeaders($headers)
        ->postJson("/api/twa/training/sessions/{$s['session']->id}/review", [
            'word_id' => $card['word_id'],
            'quality' => 5,
            'time_spent_ms' => 1200,
        ])
        ->assertOk()
        ->assertExactJsonStructure([
            'next_review_at',
            'new_interval_days',
            'easiness_factor',
            'graded',
            // null for a flash card; a reverse / audio card gets what it was sent without (docs/06 §12.2, LearningMethodTest).
            'revealed',
            // the word points of the answer (docs/32 §8.1): null with `leagues.scoring.mode` off / shadow (ReviewScoreBlockTest)
            'score',
            'card' => CONTRACT_CARD,
            'progress' => CONTRACT_PROGRESS,
            'done_reason',
            'can_continue',
            'quota' => CONTRACT_QUOTA,
        ]);

    expect($response->json('score'))->toBeNull()
        ->and($response->json('new_interval_days'))->toBeInt()
        ->and($response->json('easiness_factor'))->toBeFloat()
        ->and($response->json('next_review_at'))->toBeString();
});

it('POST /training/review carries the score block in live once v2 has started', function (): void {
    config(['leagues.scoring.mode' => 'live', 'leagues.scoring.versions.2.starts_on' => now()->subMonths(2)->toDateString()]);
    $s = contractTraining(1);
    DB::table('words')->where('lesson_id', $s['lesson']->id)->update(['lexeme_id' => Lexeme::factory()->create()->id]);
    $headers = contractHeaders($s['learner']);
    $card = $this->withHeaders($headers)->getJson("/api/twa/training/sessions/{$s['session']->id}/next")->json('card');

    $response = $this->withHeaders($headers)
        ->postJson("/api/twa/training/sessions/{$s['session']->id}/review", ['word_id' => $card['word_id'], 'quality' => 5, 'time_spent_ms' => 1200])
        ->assertOk()
        // the first meeting of a new card (a flash): nothing credited, the attempt of the day stays open
        ->assertJsonStructure(['score' => ['kind', 'reason', 'base', 'week', 'month', 'today', 'today_month']]);

    expect($response->json('score'))->toBe(['kind' => null, 'reason' => 'introductory', 'base' => 0, 'week' => 0, 'month' => 0, 'today' => null, 'today_month' => null]);
});

it('wraps every API error in the same envelope', function (): void {
    $s = contractTraining();
    $headers = contractHeaders($s['learner']);
    $openExam = contractExam();
    $closedExam = contractExam();
    $closedExam['session']->update(['status' => 'closed', 'closed_at' => now()]);

    $errors = [
        401 => $this->getJson('/api/twa/me'),
        404 => $this->withHeaders($headers)->postJson('/api/twa/training/sessions/999999/start'),
        410 => $this->withHeaders(contractHeaders($closedExam['learner']))
            ->postJson("/api/twa/exam/sessions/{$closedExam['session']->id}/join"),
        409 => $this->withHeaders(contractHeaders($openExam['learner']))
            ->getJson("/api/twa/exam/sessions/{$openExam['session']->id}/result"),
    ];

    foreach ($errors as $status => $response) {
        $response->assertStatus($status)->assertExactJsonStructure(['error' => ['code', 'message']]);
    }
});

it('ApiErrorResource builds the envelope without a data wrapper', function (): void {
    $response = ApiErrorResource::respond(418, 'teapot', 'Short and stout.');

    expect($response->getStatusCode())->toBe(418)
        ->and($response->getData(true))->toBe(['error' => ['code' => 'teapot', 'message' => 'Short and stout.']]);
});

it('ApiErrorResource adds `details` to the envelope only when there are some (docs/16 §7.6)', function (): void {
    $without = ApiErrorResource::respond(409, 'teapot', 'Short and stout.', []);
    $with = ApiErrorResource::respond(409, 'practice_session_active', 'Busy.', ['session_id' => 7, 'progress' => ['done' => 1, 'total' => 5]]);

    expect($without->getData(true))->toBe(['error' => ['code' => 'teapot', 'message' => 'Short and stout.']])
        ->and($with->getData(true))->toBe(['error' => [
            'code' => 'practice_session_active',
            'message' => 'Busy.',
            'details' => ['session_id' => 7, 'progress' => ['done' => 1, 'total' => 5]],
        ]]);
});

// --- exam -----------------------------------------------------------------

it('POST /courses/{slug}/mock-exam and the mock /result keep their exact JSON shapes', function (): void {
    CarbonImmutable::setTestNow('2026-10-20 10:00:00');
    $learner = Learner::factory()->onboarded()->create();
    Subscription::factory()->create(['subscriber_id' => $learner->id]);
    app(EntitlementResolver::class)->forget($learner);
    $course = Course::factory()->published()->create(['exam_tag' => 'ielts']);
    $lesson = Lesson::factory()->for(Stage::factory()->create(['course_id' => $course->id]))->create();
    foreach (range(1, 6) as $i) {
        Word::factory()->for($lesson)->create(['word' => "mock{$i}", 'translation' => "мок {$i}"]);
    }

    $opened = $this->withHeaders(contractHeaders($learner))
        ->postJson("/api/twa/courses/{$course->slug}/mock-exam")
        ->assertCreated()
        ->assertExactJsonStructure(['session_id', 'mode', 'course_id', 'started_at', 'ends_at', 'total_questions', 'seconds', 'resumed']);

    foreach ([...CONTRACT_FORBIDDEN_EXAM_KEYS, 'order_secret', '"questions"'] as $key) {
        expect($opened->getContent())->not->toContain($key);
    }
    expect($opened->json('mode'))->toBe('personal_mock')
        ->and($opened->json('resumed'))->toBeFalse()
        ->and($opened->json('seconds'))->toBe(1200);

    $sessionId = (int) $opened->json('session_id');
    CarbonImmutable::setTestNow('2026-10-20 10:21:00');

    $this->withHeaders(contractHeaders($learner))
        ->getJson("/api/twa/exam/sessions/{$sessionId}/result")
        ->assertOk()
        ->assertExactJsonStructure(['mode', 'correct', 'total', 'answered', 'percent', 'percentile', 'attempts', 'course_id'])
        ->assertJsonPath('mode', 'personal_mock');

    $this->withHeaders(contractHeaders(Learner::factory()->create()))
        ->getJson("/api/twa/exam/sessions/{$sessionId}/result")
        ->assertForbidden()
        ->assertExactJsonStructure(['error' => ['code', 'message']]);
});

it('POST /exam/join keeps its exact JSON shape and hides the answer key', function (): void {
    $s = contractExam();

    $response = $this->withHeaders(contractHeaders($s['learner']))
        ->postJson("/api/twa/exam/sessions/{$s['session']->id}/join")
        ->assertOk()
        ->assertExactJsonStructure([
            'session_id',
            'ends_at',
            'total_questions',
            'seconds_per_question',
            'question' => CONTRACT_EXAM_QUESTION,
        ]);

    foreach (CONTRACT_FORBIDDEN_EXAM_KEYS as $key) {
        expect($response->getContent())->not->toContain($key);
    }
    expect($response->json('total_questions'))->toBe(4)
        ->and($response->json('seconds_per_question'))->toBe(10);
});

it('GET /exam/question keeps its exact JSON shape and hides the answer key', function (): void {
    $s = contractExam();

    $response = $this->withHeaders(contractHeaders($s['learner']))
        ->getJson("/api/twa/exam/sessions/{$s['session']->id}/question?index=1")
        ->assertOk()
        ->assertExactJsonStructure(CONTRACT_EXAM_QUESTION);

    foreach (CONTRACT_FORBIDDEN_EXAM_KEYS as $key) {
        expect($response->getContent())->not->toContain($key);
    }
    expect($response->json('question_index'))->toBe(1)
        ->and($response->json('seconds_left'))->toBeInt();
});

it('POST /exam/answer keeps its exact JSON shape', function (): void {
    $s = contractExam();
    $headers = contractHeaders($s['learner']);

    $question = $this->withHeaders($headers)
        ->getJson("/api/twa/exam/sessions/{$s['session']->id}/question?index=0")
        ->json();

    $response = $this->withHeaders($headers)
        ->postJson("/api/twa/exam/sessions/{$s['session']->id}/answer", [
            'question_index' => 0,
            'word_id' => $question['word_id'],
            'selected_option_index' => 0,
            'time_spent_ms' => 500,
        ])
        ->assertOk()
        ->assertExactJsonStructure([
            'is_correct',
            'correct_option',
            'score_earned',
            'total_score',
            'has_next',
            'next_question',
        ]);

    expect($response->json('correct_option'))->toBeInt()
        ->and($response->json('has_next'))->toBeTrue()
        ->and($response->json('next_question'))->toBeNull();
});

it('GET /exam/result keeps its exact JSON shape', function (): void {
    $s = contractExam();
    $question = app(ExamQuestionPersonalizer::class)->questionAt($s['session'], $s['learner'], 0);

    ExamAnswer::query()->create([
        'exam_session_id' => $s['session']->id,
        'learner_id' => $s['learner']->id,
        'word_id' => $question['word_id'],
        'selected_translation' => $question['correct_translation'],
        'is_correct' => true,
        'score' => 18,
        'time_spent_ms' => 900,
        'answered_at' => now(),
    ]);
    $s['session']->update(['status' => 'closed', 'closed_at' => now()]);

    $response = $this->withHeaders(contractHeaders($s['learner']))
        ->getJson("/api/twa/exam/sessions/{$s['session']->id}/result")
        ->assertOk()
        ->assertExactJsonStructure([
            'learner_score',
            'rank',
            'total_participants',
            'leaderboard' => ['*' => ['rank', 'name', 'score']],
        ]);

    expect($response->json('learner_score'))->toBe(18)
        ->and($response->json('rank'))->toBe(1)
        ->and($response->json('leaderboard'))->toBeArray()->toHaveCount(1);
});

it('ExamQuestionResource exposes only the allow-listed fields of the personalizer view', function (): void {
    $s = contractExam();
    $question = app(ExamQuestionPersonalizer::class)->questionAt($s['session'], $s['learner'], 0);

    // The raw view really does carry the answer key ...
    expect($question)->toHaveKeys(CONTRACT_FORBIDDEN_EXAM_KEYS);

    $payload = (new ExamQuestionResource(new ServedExamQuestion($question, 7)))->toArray(Request::create('/'));

    // ... and the resource drops it.
    expect(array_keys($payload))->toBe(CONTRACT_EXAM_QUESTION)
        ->and($payload['seconds_left'])->toBe(7);
});

it('GET /assignments keeps its exact JSON shape (docs/04 A.9)', function (): void {
    $lesson = Lesson::factory()->for(Stage::factory()->for(Course::factory()->published())->create(['number' => 2]))->create(['number' => 3]);
    $org = Organization::factory()->create();
    $group = TelegramGroup::factory()->create(['organization_id' => $org->id, 'course_id' => $lesson->stage?->course_id]);
    $learner = Learner::factory()->memberOf($group)->create();
    Assignment::factory()->create(['organization_id' => $org->id, 'telegram_group_id' => $group->id, 'lesson_id' => $lesson->id]);

    $response = $this->withHeaders(contractHeaders($learner))
        ->getJson('/api/twa/assignments')
        ->assertOk()
        ->assertExactJsonStructure([
            'assignments' => [[
                'id', 'title', 'group', 'lesson_id', 'stage', 'lesson', 'due_at', 'overdue',
                'progress_pct', 'completed', 'completed_at', 'late',
            ]],
        ]);

    expect($response->json('assignments.0.lesson_id'))->toBe($lesson->id)
        ->and($response->json('assignments.0.stage'))->toBe(2)
        ->and($response->json('assignments.0.lesson'))->toBe(3)
        ->and($response->json('assignments.0.overdue'))->toBeFalse()
        ->and($response->json('assignments.0.progress_pct'))->toBe(0)
        ->and($response->json('assignments.0.completed'))->toBeFalse()
        ->and($response->json('assignments.0.completed_at'))->toBeNull()
        ->and($response->json('assignments.0.late'))->toBeFalse();

    $bare = Learner::factory()->create();
    $this->withHeaders(contractHeaders($bare))->getJson('/api/twa/assignments')->assertOk()->assertExactJson(['assignments' => []]);
});

it('GET /referrals keeps its exact JSON shape (docs/04 A.12)', function (): void {
    config(['telegram.bot_username' => 'LexiFlowBot']);
    $learner = Learner::factory()->create();
    $friend = Learner::factory()->create(['first_name' => 'Bek']);
    Referral::factory()->create(['referrer_learner_id' => $learner->id, 'referee_learner_id' => $friend->id]);

    $response = $this->withHeaders(contractHeaders($learner))
        ->getJson('/api/twa/referrals')
        ->assertOk()
        ->assertExactJsonStructure([
            'code', 'link',
            'activation' => ['days', 'reviews_per_day', 'window_days'],
            'milestone_days',
            'counts' => ['invited', 'activated', 'counted'],
            'milestones' => ['*' => ['friends', 'days', 'reached_at', 'rewarded']],
            'next' => ['friends', 'remaining'],
            'referrals' => [['first_name', 'status', 'linked_at']],
        ]);

    expect($response->json('code'))->toMatch('/^[A-Z2-9]{8}$/')
        ->and($response->json('link'))->toBe('https://t.me/LexiFlowBot?start=ref_'.$response->json('code'))
        ->and($response->json('milestones'))->toBe([
            ['friends' => 3, 'days' => 7, 'reached_at' => null, 'rewarded' => false],
            ['friends' => 6, 'days' => 7, 'reached_at' => null, 'rewarded' => false],
        ])
        ->and($response->json('next'))->toBe(['friends' => 3, 'remaining' => 3])
        ->and($response->json('referrals.0.first_name'))->toBe('Bek')
        ->and($response->json('referrals.0.status'))->toBe('pending');
});

it('GET /league keeps its exact JSON shape (docs/04 A.13)', function (): void {
    config(['leagues.timezone' => 'Asia/Tashkent']);
    $this->travelTo(CarbonImmutable::parse('2026-10-21 05:00:00', 'UTC'));
    $learner = Learner::factory()->create(['first_name' => 'Me']);
    $closed = LeagueWeek::factory()->startingOn('2026-10-12')->closed()->create();
    LeagueMember::factory()->closed('promoted', 1, 90)->create([
        'league_group_id' => LeagueGroup::factory()->create(['league_week_id' => $closed->id, 'tier' => 0])->id,
        'learner_id' => $learner->id,
    ]);
    $week = LeagueWeek::factory()->startingOn('2026-10-19')->create();
    $group = LeagueGroup::factory()->create(['league_week_id' => $week->id, 'tier' => 1]);
    LeagueMember::factory()->create(['league_group_id' => $group->id, 'learner_id' => $learner->id]);
    LeagueMember::factory()->create(['league_group_id' => $group->id]);
    LearnerDailyStats::factory()->create(['learner_id' => $learner->id, 'date' => '2026-10-20', 'reviews_count' => 4, 'correct_count' => 3]);

    $response = $this->withHeaders(contractHeaders($learner))
        ->getJson('/api/twa/league')
        ->assertOk()
        ->assertExactJsonStructure([
            'enabled', 'opted_out',
            'week' => ['starts_on', 'ends_on', 'closes_at'],
            'rules' => ['capacity', 'promote', 'demote', 'tiers'],
            'membership' => [
                'tier', 'tier_key', 'rank', 'points', 'members_count', 'zone', 'points_to_promote', 'points_to_safety',
                'standings' => ['*' => ['rank', 'name', 'points', 'is_me', 'pro_emoji']],
            ],
            'last_week' => ['starts_on', 'tier', 'tier_key', 'result', 'rank', 'points'],
        ]);

    expect($response->json('membership.points'))->toBe(7)
        ->and($response->json('membership.standings.0'))->toBe(['rank' => 1, 'name' => 'Me', 'points' => 7, 'is_me' => true, 'pro_emoji' => null])
        ->and($response->json('last_week.result'))->toBe('promoted');

    $bare = Learner::factory()->create();
    $this->withHeaders(contractHeaders($bare))
        ->getJson('/api/twa/league')
        ->assertOk()
        ->assertExactJsonStructure(['enabled', 'opted_out', 'week' => ['starts_on', 'ends_on', 'closes_at'], 'rules' => ['capacity', 'promote', 'demote', 'tiers'], 'membership', 'last_week'])
        ->assertJsonPath('membership', null)
        ->assertJsonPath('last_week', null);
});

it('GET /friends keeps its exact JSON shape (docs/04 A.13)', function (): void {
    config(['telegram.bot_username' => 'LexiFlowBot', 'game.access' => 'off']); // the list of a closed game: no camel_asset
    $me = Learner::factory()->create(['referral_code' => 'CONTRACT']);
    $friend = Learner::factory()->create(['first_name' => 'Bek']);
    $asker = Learner::factory()->create(['first_name' => 'Ana']);
    Friendship::factory()->between($me, $friend)->create();
    Friendship::factory()->pending()->between($asker, $me, $asker)->create();
    Friendship::factory()->pending()->between($me, Learner::factory()->create(), $me)->create();

    $this->withHeaders(contractHeaders($me))
        ->getJson('/api/twa/friends')
        ->assertOk()
        ->assertExactJsonStructure([
            'invite_link', 'limit',
            'friends' => [['id', 'first_name', 'pro_emoji', 'streak', 'words_learned', 'since']],
            'incoming' => [['id', 'first_name', 'requested_at']],
            'outgoing' => [['id', 'first_name', 'requested_at']],
        ])
        ->assertJsonPath('invite_link', 'https://t.me/LexiFlowBot?start=f_CONTRACT');
});

it('GET /friends adds only camel_asset to every friend while the game is open (docs/04 A.14)', function (): void {
    config(['game.access' => 'all']);
    $me = Learner::factory()->create();
    Friendship::factory()->between($me, Learner::factory()->create())->create();

    $this->withHeaders(contractHeaders($me))
        ->getJson('/api/twa/friends')
        ->assertOk()
        ->assertExactJsonStructure([
            'invite_link', 'limit',
            'friends' => [['id', 'first_name', 'pro_emoji', 'streak', 'words_learned', 'since', 'camel_asset']],
            'incoming', 'outgoing',
        ])
        ->assertJsonPath('friends.0.camel_asset', null);
});

it('GET /challenges and the challenge actions keep their exact JSON shape (docs/04 A.13)', function (): void {
    $me = Learner::factory()->create();
    $friend = Learner::factory()->create();
    $row = Friendship::factory()->between($me, $friend)->create();
    Challenge::factory()->create(['challenger_id' => $friend->id, 'opponent_id' => $me->id, 'status' => 'finished', 'scores' => ['challenger' => 3, 'opponent' => 5], 'winner_learner_id' => $me->id]);
    $entry = ['id', 'status', 'metric', 'days', 'role', 'friend_name', 'friendship_id', 'starts_on', 'ends_on', 'created_at', 'my_score', 'their_score', 'result'];

    $this->withHeaders(contractHeaders($me))->getJson('/api/twa/challenges')
        ->assertOk()
        ->assertExactJsonStructure(['days', 'open', 'finished' => [$entry]])
        ->assertJsonPath('finished.0.result', 'won')
        ->assertJsonPath('finished.0.my_score', 5)
        ->assertJsonPath('finished.0.their_score', 3);

    $this->withHeaders(contractHeaders($me))->postJson('/api/twa/challenges', ['friendship_id' => $row->id, 'metric' => 'reviews'])
        ->assertCreated()
        ->assertExactJsonStructure($entry);

    $this->withHeaders(contractHeaders($me))->postJson('/api/twa/challenges', ['friendship_id' => $row->id, 'metric' => 'reviews'])
        ->assertStatus(409)
        ->assertExactJsonStructure(['error' => ['code', 'message']]);
});
