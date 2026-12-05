<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Administration\Services\PanelRequestMemo;
use App\Domain\Analytics\Services\ProductEventBuffer;
use App\Domain\Billing\Providers\Click\ClickSignature;
use App\Domain\Billing\Providers\ClickProvider;
use App\Domain\Billing\Providers\Payme\PaymeAuth;
use App\Domain\Billing\Providers\PaymeProvider;
use App\Domain\Billing\Providers\TelegramStarsProvider;
use App\Domain\Billing\Services\BillingProviderRegistry;
use App\Domain\Billing\Services\NewWordQuota;
use App\Domain\Content\Contracts\SpeechSynthesizer;
use App\Domain\Content\Services\Tts\ConfiguredSpeechSynthesizer;
use App\Domain\Content\Services\Tts\GoogleServiceAccount;
use App\Domain\Engagement\Services\Scoring\WordScoreHooks;
use App\Domain\Learning\Contracts\AnswerScoreRecorder;
use App\Domain\Learning\Contracts\NewCardBudgetResolver;
use App\Domain\Learning\Support\FsrsParameters;
use App\Domain\Learning\Support\HardRoundPolicy;
use App\Domain\Learning\Support\LadderPolicy;
use App\Domain\Learning\Support\LearningPolicy;
use App\Domain\Learning\Support\SprintPolicy;
use App\Domain\Localization\Services\LocaleResolver;
use App\Domain\Operations\Support\CacheCircuitBreaker;
use App\Domain\Operations\Support\CircuitBreakerFailoverRepository;
use App\Domain\Operations\Support\CircuitBreakerFailoverStore;
use App\Domain\Operations\Support\PureCache;
use App\Domain\Organizations\Services\OrgRequestMemo;
use App\Domain\Practice\Contracts\SessionScoreRecorder;
use App\Domain\Telegram\Contracts\TelegramClient;
use App\Domain\Telegram\Services\IrazasyedTelegramClient;
use App\Domain\Telegram\Services\TelegramKeyboardFactory;
use App\Domain\Telegram\Services\TelegramMessageRateLimiter;
use App\Domain\Twa\Services\InitDataValidator;
use App\Domain\Twa\Services\JwtService;
use App\Http\Middleware\AtomicThrottle;
use App\Http\Middleware\PublishNotificationsOutsideApi;
use App\Models\Learner;
use App\Models\Organization;
use App\Models\Payment;
use App\Observers\TelegramGroupObserver;
use App\Observers\WordTranslationObserver;
use App\Policies\Org\OrgPolicyResolver;
use Filament\Notifications\Http\Middleware\PublishNotifications;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Http\Kernel as FoundationKernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Telegram\Bot\Api;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // `throttle:*` (the alias of the kernel points at ThrottleRequests): the check, the hit and the remaining count in one Redis
        // command per limiter instead of five (docs/19 §5.1, R12i); on a non-Redis limiter store the parent does the work.
        $this->app->bind(ThrottleRequests::class, AtomicThrottle::class);

        $this->app->singleton(IrazasyedTelegramClient::class, function (): IrazasyedTelegramClient {
            return new IrazasyedTelegramClient(
                new Api((string) config('telegram.bot_token')),
                $this->app->make(TelegramKeyboardFactory::class),
                $this->app->make(TelegramMessageRateLimiter::class),
            );
        });
        $this->app->alias(IrazasyedTelegramClient::class, TelegramClient::class);

        $this->app->singleton(TelegramMessageRateLimiter::class, function (): TelegramMessageRateLimiter {
            return new TelegramMessageRateLimiter(
                maxMessages: max(1, (int) config('telegram.outbound_rate_limit.max_messages', 20)),
                windowSeconds: max(1, (int) config('telegram.outbound_rate_limit.window_seconds', 60)),
                globalPerSecond: max(0, (int) config('telegram.outbound.global_per_second', 25)),
            );
        });

        // The pure cache store (docs/19 §4): PureCache::store() resolves it here, so a test can swap it with instance().
        // Not a singleton: the cache manager already keeps one repository per store name.
        $this->app->bind(PureCache::CONTAINER_KEY, fn (): Repository => PureCache::resolve());

        // The cache driver of the pure store's chain (config/cache.php `lru`): Laravel's failover chain with a circuit
        // breaker in front of the Redis member (docs/19 §4.1). Registered before any provider boots, so no store can be
        // resolved on a manager that does not know the driver yet.
        $this->app->booting(function (): void {
            Cache::extend('failover_breaker', function (Application $app, array $config): Repository {
                /** @var CacheManager $manager */
                $manager = $app->make('cache');
                $breaker = new CacheCircuitBreaker(
                    directory: (string) ($config['marker_path'] ?? storage_path('framework/cache/circuits')),
                    openSeconds: max(1, (int) ($config['open_seconds'] ?? 15)),
                );
                /** @var list<string> $members */
                $members = array_values((array) ($config['stores'] ?? []));

                // The chain's repository drops many keys with one call; it fires no cache events of its own - its
                // members do (as with the framework's failover driver, which builds its repository without events).
                return new CircuitBreakerFailoverRepository(
                    new CircuitBreakerFailoverStore($manager, $app->make(Dispatcher::class), $members, $breaker),
                    Arr::only($config, ['store']),
                );
            });
        });

        $this->app->singleton(InitDataValidator::class, function (): InitDataValidator {
            return new InitDataValidator((string) config('telegram.bot_token'));
        });

        // The speech synthesizer (docs/26 §5.1): ConfiguredSpeechSynthesizer picks the driver of TTS_DRIVER at each synthesis, not
        // here - a typo in TTS_DRIVER must not break the services that take a synthesizer in their constructors (the word audio
        // and the practice audio of the screens of a learner); only the synthesis fails (tts_service_not_configured).
        // The Google service account IS a singleton (docs/26 §9.1): the parsed key and the signed JWT live in it only.
        $this->app->singleton(GoogleServiceAccount::class);
        $this->app->bind(SpeechSynthesizer::class, ConfiguredSpeechSynthesizer::class);

        // New-card budget for CardPicker: the plan's daily limit of new words (Free 20, Pro unlimited; docs/12 §5.3).
        $this->app->bind(NewCardBudgetResolver::class, NewWordQuota::class);

        // The word points of an answer (docs/32 §3.1): the training and the game hand their answers to the contract, not to Engagement;
        // WordScoreHooks wraps WordScoreService with the follow-ups after the commit (achievement long_recall_25, score.day_capped).
        $this->app->bind(AnswerScoreRecorder::class, WordScoreHooks::class);
        // The points of a finished practice session (docs/44 §3.2) go through the same wrapper: the seat in the week after the commit.
        $this->app->bind(SessionScoreRecorder::class, WordScoreHooks::class);

        // Payment providers register themselves here as they land (2A.3 Stars, 2A.4 Payme,
        // 2A.5 Click); whether one is sellable is `billing.providers.<key>.enabled` (docs/13 §2.2).
        $this->app->singleton(BillingProviderRegistry::class, function (): BillingProviderRegistry {
            $registry = new BillingProviderRegistry;
            $registry->register($this->app->make(TelegramStarsProvider::class));
            $registry->register($this->app->make(PaymeProvider::class));
            $registry->register($this->app->make(ClickProvider::class));

            return $registry;
        });

        // The access checks of the panels (the role and the visible groups in `/org`, the groups of a teacher in
        // `/admin`) are read once per request or queued job: a scoped binding is forgotten by the queue worker before
        // each job and by Octane between requests (docs/20 F4, A11).
        $this->app->scoped(OrgRequestMemo::class);
        $this->app->scoped(PanelRequestMemo::class);

        // The product events of an API request, written with one INSERT after the response: the state of one request, so
        // scoped; the recorder and the middleware take it from the current container (ProductEventBuffer, docs/21 §2.2 №11-12, 13a).
        $this->app->scoped(ProductEventBuffer::class);

        // The words whose cached translations an open transaction has changed are gathered by the observer and dropped with ONE call
        // after the commit (docs/19 K4). Eloquent makes the observer anew for every event, so the rows of an import share the state
        // only through a binding: one instance for the request or the job, forgotten with it.
        $this->app->scoped(WordTranslationObserver::class);

        // The same for the members of a group that is being deleted: the observer enumerates them in `deleting` (the cascade is about to
        // remove their rows) and uses them in `deleted`, which is a different event and, without a binding, a different observer.
        $this->app->scoped(TelegramGroupObserver::class);

        // Keys are read per request (not a singleton): a rotated PAYME_KEY / PAYME_TEST_KEY applies at once in tests and after config:cache.
        $this->app->bind(PaymeAuth::class, static fn (): PaymeAuth => PaymeAuth::fromConfig());
        $this->app->bind(ClickSignature::class, static fn (): ClickSignature => ClickSignature::fromConfig());

        // The method settings (docs/06 §12) are read per request, not a singleton: a `config()` change applies to the next request (in a test: after
        // `app()->forgetScopedInstances()`, the #[Scoped] services hold the policy they were built with - docs/21 §3.5).
        $this->app->bind(LadderPolicy::class, static fn (): LadderPolicy => LadderPolicy::fromConfig());
        $this->app->bind(SprintPolicy::class, static fn (): SprintPolicy => SprintPolicy::fromConfig());
        $this->app->bind(HardRoundPolicy::class, static fn (): HardRoundPolicy => HardRoundPolicy::fromConfig());

        $this->app->singleton(LearningPolicy::class, function (): LearningPolicy {
            /** @var array<string, mixed> $config */
            $config = (array) config('learning', []);

            return LearningPolicy::fromConfig($config);
        });

        $this->app->singleton(FsrsParameters::class, function (): FsrsParameters {
            /** @var array<string, mixed> $config */
            $config = (array) config('learning.fsrs', []);

            return FsrsParameters::fromConfig($config);
        });

        $this->app->singleton(JwtService::class, function (): JwtService {
            return new JwtService(
                secret: (string) config('twa.jwt.secret'),
                ttl: (int) config('twa.jwt.ttl', 900),
                alg: (string) config('twa.jwt.alg', 'HS256'),
                issuer: (string) config('twa.jwt.iss', 'lexiflow'),
            );
        });
    }

    public function boot(): void
    {
        // There is no lang/en: a key missing in uz must resolve to the ru text, not
        // render raw. config/localization.php is the single source of truth (this also
        // overrides a stale APP_FALLBACK_LOCALE=en copied from an old .env.example).
        $this->app->setFallbackLocale($this->app->make(LocaleResolver::class)->fallback());

        // Fail fast on an inconsistent SRS configuration (e.g. learn-ahead window
        // shorter than the longest learning step): LearningPolicy throws with an
        // actionable message, so `artisan config:cache` in the container
        // entrypoint and the health check fail at deploy time rather than the
        // first learner request silently ending sessions early (docs/06 §3.1).
        $this->app->make(LearningPolicy::class);
        $this->app->make(FsrsParameters::class);

        // `subscriptions.subscriber_type` stores 'learner' / 'organization' (docs/12 §1.9).
        Relation::morphMap(['learner' => Learner::class, 'organization' => Organization::class]);

        // The model observers (entitlement caches, money widgets, course tree, word translations, the org staff memory) are not
        // registered here: they hang on their models as #[ObservedBy], so a request loads only the models it really uses
        // (registering them all here cost ~2.5 ms of class loading on every request). The scoped bindings above stay.

        // `/org` cabinet: tenant-aware policies replace the platform ones while that panel is served (docs/13 §6.3).
        OrgPolicyResolver::register();

        // A process that handles many requests without Octane (the test suite) would carry the memories of the
        // panels from one request into the next; FPM and Octane do not need this, it costs them nothing.
        Event::listen(RequestHandled::class, function (): void {
            foreach ([OrgRequestMemo::class, PanelRequestMemo::class] as $memo) {
                if ($this->app->resolved($memo)) {
                    $this->app->make($memo)->flush();
                }
            }
        });

        // Filament puts PublishNotifications into the global middleware, where it also wraps API calls and webhooks.
        $this->swapNotificationsMiddleware();

        RateLimiter::for('login', function (Request $request): Limit {
            $email = (string) $request->input('email', '');

            return Limit::perMinute(5)
                ->by(Str::lower($email).'|'.$request->ip());
        });

        // 60/min per IP: a mobile carrier's CGNAT address serves whole classrooms. The per-person
        // cap (10/min per Telegram user) can only be applied after the initData HMAC check, so it
        // lives in AuthController ('twa-auth-user|{telegram_user_id}'), docs/12 §8.
        RateLimiter::for('twa-auth', function (Request $request): Limit {
            return Limit::perMinute(60)->by((string) $request->ip());
        });

        RateLimiter::for('twa-api', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return Limit::perMinute(100)->by('twa-api|'.$key);
        });

        RateLimiter::for('twa-review', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return Limit::perMinute(60)->by('twa-review|'.$key);
        });

        RateLimiter::for('twa-session-create', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            // Opening a personal session is idempotent; the cap only stops scripts from hammering it.
            return Limit::perMinute(10)->by('twa-session-create|'.$key);
        });

        RateLimiter::for('twa-exam-answer', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            // Exam pace cap: ~30 answers/min protects against script spam
            // while leaving headroom for 10-questions-in-2-minutes sprints.
            return Limit::perMinute(30)->by('twa-exam-answer|'.$key);
        });

        RateLimiter::for('twa-decks', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return Limit::perMinute(30)->by('twa-decks|'.$key);
        });

        RateLimiter::for('twa-word-notes', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            // A note is typed by hand on a card (docs/06 §12.3): a few a minute; the cap stops scripts rewriting rows.
            return Limit::perMinute(30)->by('twa-word-notes|'.$key);
        });

        // The onboarding of the Mini App (docs/40 §2.1): a step is a quick tap, but nothing in it is worth more than 30 a minute.
        RateLimiter::for('twa-onboarding', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return Limit::perMinute(30)->by('twa-onboarding|'.$key);
        });

        RateLimiter::for('twa-deck-import', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            // One import is up to 500 lines of inserts: a human pastes a few lists a minute.
            return Limit::perMinute(10)->by('twa-deck-import|'.$key);
        });

        RateLimiter::for('twa-promo', function (Request $request): array {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');

            // Guessing codes: 5/min per learner; 60/min per IP — mobile carriers put
            // whole classrooms behind one CGNAT address, so the IP cap only has to stop
            // scripted guessing from many accounts, not legitimate bursts (docs/12 §8).
            return [
                Limit::perMinute(5)->by('twa-promo|learner|'.($ctx['learner_id'] ?? $request->ip())),
                Limit::perMinute(60)->by('twa-promo|ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('twa-checkout', function (Request $request): array {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');

            // Every checkout is a row in payment_orders and a call to the payment provider:
            // 10/min per learner; the IP cap is wide because carriers share addresses (docs/13 §5).
            return [
                Limit::perMinute(10)->by('twa-checkout|learner|'.($ctx['learner_id'] ?? $request->ip())),
                Limit::perMinute(120)->by('twa-checkout|ip|'.$request->ip()),
            ];
        });

        // Cancel / resume of auto-renewal (a provider call each for Stars): 6/min per learner, shared by both.
        RateLimiter::for('twa-subscription', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return Limit::perMinute(6)->by('twa-subscription|'.$key);
        });

        // "A Pro offer was seen" (docs/13 §5.1): a dozen places at most per screen change; a script is cut at 20/min per learner.
        RateLimiter::for('twa-offer-viewed', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return Limit::perMinute(20)->by('twa-offer-viewed|'.$key);
        });

        // Timing marks of an open (docs/04 A.21): one send per open of the Mini App; a script is cut at 6/min per learner.
        RateLimiter::for('twa-client-timing', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return Limit::perMinute(6)->by('twa-client-timing|'.$key);
        });

        // Payment provider webhooks (docs/13 §4): 120/min per caller IP; the provider retries on 429 like on any non-200.
        RateLimiter::for('billing-webhook', function (Request $request): Limit {
            return Limit::perMinute(120)->by('billing-webhook|ip|'.$request->ip());
        });

        // The public return page after a Payme / Click checkout: read-only, by order token.
        RateLimiter::for('billing-return', function (Request $request): Limit {
            return Limit::perMinute(30)->by('billing-return|ip|'.$request->ip());
        });

        RateLimiter::for('twa-organizations', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return Limit::perMinute(10)->by('twa-organizations|'.$key);
        });

        // Friend requests, answers and challenges (docs/13 §7.5): a few taps a minute are normal, a script is not.
        RateLimiter::for('twa-friends', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return Limit::perMinute(30)->by('twa-friends|'.$key);
        });

        // "Share" through the bot (docs/36 §1в, docs/07 §6): every prepare may be a Bot API call (savePreparedInlineMessage), cached
        // answers count too. Over it the Mini App falls back to `t.me/share/url`.
        RateLimiter::for('twa-share', function (Request $request): array {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return [
                Limit::perMinute(max(1, (int) config('share.prepare.per_minute', 20)))->by('twa-share|m|'.$key),
                Limit::perDay(max(1, (int) config('share.prepare.per_day', 100)))->by('twa-share|d|'.$key),
            ];
        });

        // The client's events of "share" (analytics only, docs/36 H7).
        RateLimiter::for('twa-share-event', function (Request $request): Limit {
            /** @var array{learner_id:int}|null $ctx */
            $ctx = $request->attributes->get('twa');
            $key = $ctx['learner_id'] ?? $request->ip();

            return Limit::perMinute(max(1, (int) config('share.events_per_minute', 30)))->by('twa-share-event|'.$key);
        });

        // Practice and battle (docs/16 §7.5), all keyed by the learner. The creation limiters sit on top of `twa-api`; the answers of
        // a session, the audio and the battle poll are OUTSIDE it, with a bucket of their own.
        foreach ([
            'twa-practice-open' => 10,   // a session = a snapshot + the queries of the material
            'twa-practice-answer' => 240, // start / answer / replace, outside `twa-api`: a match is a request, a human makes 2-3 a second at most
            'twa-practice-audio' => 60,  // 5 clips at once when a room is entered
            'twa-battle-invite' => 5,    // an invitation = a snapshot, rows, a DM to the friend
            'twa-battle-action' => 60,   // accept / decline / cancel / ready / surrender / answer / audio-failed
            'twa-battle-poll' => 90,     // a poll every 2 s is 30 a minute, two tabs 60: a bucket of its own, not "no limit"
            'twa-game-start' => 10,      // a run = a snapshot + the queries of the material (docs/18 §12.8)
            'twa-game-answer' => 120,    // an answer or a hint of a run; `twa-api` (100) applies too
            // The cup of a group (docs/33 §7.2, docs/07 §6, K7): the invitation and the table may call Telegram (getChatMember).
            'twa-cup-read' => 30,        // by-code, the table, the state of today
            'twa-cup-join' => 10,        // joining (a fresh getChatMember) and the name
            'twa-cup-start' => 10,       // the start of the round of the day (a fresh getChatMember, maybe the snapshot of the day)
            'twa-cup-answer' => 90,      // an answer of a round; `twa-api` (100) applies too
            'twa-cup-admin' => 10,       // setup, publish, settings, cancel: a getChatMember of the administrator every time
        ] as $name => $perMinute) {
            RateLimiter::for($name, function (Request $request) use ($name, $perMinute): Limit {
                /** @var array{learner_id:int}|null $ctx */
                $ctx = $request->attributes->get('twa');

                return Limit::perMinute($perMinute)->by($name.'|'.($ctx['learner_id'] ?? $request->ip()));
            });
        }

        // The duels of a cup (docs/04 A.23d, docs/07 §6, D2), by the learner: a challenge, an acceptance, a decline, a withdrawal (a
        // getChatMember of the one who acts, a battle at the acceptance); the poll of one duel by the waiting screen - a bucket of its own.
        foreach (['twa-cup-duel' => 'cup.duel.http.actions_per_minute', 'twa-cup-duel-poll' => 'cup.duel.http.polls_per_minute'] as $name => $key) {
            RateLimiter::for($name, function (Request $request) use ($name, $key): Limit {
                /** @var array{learner_id:int}|null $ctx */
                $ctx = $request->attributes->get('twa');

                return Limit::perMinute(max(1, (int) config($key, 20)))->by($name.'|'.($ctx['learner_id'] ?? $request->ip()));
            });
        }
    }

    /**
     * Replaces Filament's global `PublishNotifications` with the variant that steps aside for `/api/*` and the webhooks
     * (the mailbox is not even built there). The panels keep the original behaviour. If Filament has not registered the
     * middleware (or a version changes how), nothing is replaced and the original keeps working.
     */
    private function swapNotificationsMiddleware(): void
    {
        $swap = static function (HttpKernel $kernel): void {
            if (! $kernel instanceof FoundationKernel) {
                return;
            }

            $global = $kernel->getGlobalMiddleware();
            if (! in_array(PublishNotifications::class, $global, true)) {
                return;
            }

            $kernel->setGlobalMiddleware(array_map(
                static fn (mixed $middleware): mixed => $middleware === PublishNotifications::class ? PublishNotificationsOutsideApi::class : $middleware,
                $global,
            ));
        };

        // HTTP: the kernel is already built and Filament has already prepended its middleware. Console: the kernel is built
        // later (if ever); Filament's own callback was registered before this one.
        if ($this->app->resolved(HttpKernel::class)) {
            $swap($this->app->make(HttpKernel::class));
        } else {
            $this->app->afterResolving(HttpKernel::class, $swap);
        }
    }
}
