<?php

declare(strict_types=1);

use App\Domain\Practice\Enums\PracticeMode;
use App\Models\Learner;
use App\Models\PracticeSession;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\Practice\FakeEchoMode;
use Tests\Support\Practice\PairsTimedKit;
use Tests\Support\Practice\PracticeKit;

/*
 * docs/16 §7.5: six limiters, keyed by the learner (`twa-api` is the common one). Opening sits on top of `twa-api`;
 * the answers of a session and the audio live OUTSIDE it (a timed game is a request per match, five clips are loaded at once:
 * neither may eat the budget of 100 requests a minute). The limiters of
 * the battle (invite, action, poll) are registered here; their routes arrive with 18.6b.
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    CarbonImmutable::setTestNow('2026-10-30 10:00:00');
    PracticeKit::openAccess();
});

afterEach(fn () => CarbonImmutable::setTestNow());

/** The middleware of a named route. @return list<string> */
function limiterMiddleware(string $route): array
{
    $found = Route::getRoutes()->getByName($route);
    if ($found === null) {
        throw new RuntimeException("No route {$route}.");
    }

    return array_values(array_filter(
        array_map('strval', $found->gatherMiddleware()),
        static fn (string $name): bool => str_starts_with($name, 'throttle:'),
    ));
}

it('registers the limiters of docs/16 §7.5 with their budgets, one bucket per learner and the IP for nobody', function (): void {
    $budgets = [
        'twa-practice-open' => 10,
        'twa-practice-answer' => 240,
        'twa-practice-audio' => 60,
        'twa-battle-invite' => 5,
        'twa-battle-action' => 60,
        'twa-battle-poll' => 90,
    ];

    foreach ($budgets as $name => $perMinute) {
        $limiter = RateLimiter::limiter($name);
        expect($limiter)->not->toBeNull();

        $request = Request::create('/api/twa/practice/hub', 'GET', server: ['REMOTE_ADDR' => '10.1.2.3']);
        $anonymous = $limiter($request);
        $request->attributes->set('twa', ['learner_id' => 42]);
        $known = $limiter($request);

        expect($known)->toBeInstanceOf(Limit::class)
            ->and($known->maxAttempts)->toBe($perMinute)
            ->and($known->decaySeconds)->toBe(60)
            ->and($known->key)->toBe("{$name}|42")
            ->and($anonymous->key)->toBe("{$name}|10.1.2.3");
    }
});

it('puts each route behind the limiters the document names, and the audio outside `twa-api`', function (): void {
    expect(limiterMiddleware('twa.practice.hub'))->toBe(['throttle:twa-api'])
        ->and(limiterMiddleware('twa.practice.sessions.show'))->toBe(['throttle:twa-api'])
        ->and(limiterMiddleware('twa.practice.sessions.store'))->toBe(['throttle:twa-api', 'throttle:twa-practice-open'])
        ->and(limiterMiddleware('twa.practice.sessions.answer'))->toBe(['throttle:twa-practice-answer'])
        ->and(limiterMiddleware('twa.practice.sessions.replace'))->toBe(['throttle:twa-practice-answer'])
        ->and(limiterMiddleware('twa.practice.sessions.start'))->toBe(['throttle:twa-practice-answer'])
        ->and(limiterMiddleware('twa.practice.sessions.audio'))->toBe(['throttle:twa-practice-audio']);
});

it('refuses the 11th opening of a session in a minute with 429, for that learner only', function (): void {
    PracticeKit::fake(PracticeMode::Collocation);
    [$course] = PracticeKit::course();
    $learner = Learner::factory()->create();
    $headers = PracticeKit::headers($learner);
    $open = fn (array $headers) => $this->withHeaders($headers)->postJson('/api/twa/practice/sessions', ['mode' => 'collocation', 'course' => $course->slug]);

    $open($headers)->assertCreated();
    foreach (range(2, 10) as $_) {
        $open($headers)->assertStatus(409); // the session is on: refused, but it counts
    }
    $open($headers)->assertStatus(429)->assertHeader('Retry-After');

    $open(PracticeKit::headers(Learner::factory()->create()))->assertCreated();
    $this->withHeaders($headers)->getJson("/api/twa/practice/hub?course={$course->slug}")->assertOk();
    expect(PracticeSession::query()->count())->toBe(2);
});

it('keeps the answers outside `twa-api`: 110 answers in a minute of a timed game get no 429, the bucket of the answers (240) stops the 241st', function (): void {
    [$learner, $course] = PairsTimedKit::world();
    $headers = PracticeKit::headers($learner);
    $session = $this->withHeaders($headers)->postJson('/api/twa/practice/sessions', ['mode' => 'pairs_timed', 'course' => $course->slug])->assertCreated()->json();
    $started = $this->withHeaders($headers)->postJson("/api/twa/practice/sessions/{$session['id']}/start")->assertOk()->json();
    $element = $started['current']['id'];
    $wrong = ['request_id' => (string) Str::uuid(), 'element_id' => $element, 'answer' => ['left_id' => $started['current']['left'][0]['id'], 'right_id' => $started['current']['right'][0]['id']]];

    // 110 answers (right or wrong, each is a request): never a 429 - the answer of the minute 101 would have been one in `twa-api`.
    foreach (range(1, 110) as $_) {
        expect($this->withHeaders($headers)->postJson("/api/twa/practice/sessions/{$session['id']}/answer", [...$wrong, 'request_id' => (string) Str::uuid()])->status())->not->toBe(429);
    }

    // The common bucket is full (100) and stops the routes behind it, not the answers.
    PracticeKit::resetLimiters($learner);
    PracticeKit::exhaust('twa-api', $learner, 100);
    $this->withHeaders($headers)->getJson("/api/twa/practice/sessions/{$session['id']}")->assertStatus(429);
    expect($this->withHeaders($headers)->postJson("/api/twa/practice/sessions/{$session['id']}/answer", [...$wrong, 'request_id' => (string) Str::uuid()])->status())->not->toBe(429);
    PracticeKit::resetLimiters($learner);

    // The bucket of the answers is shared by `start`, `answer` and `replace`, and no other route is behind it.
    PracticeKit::exhaust('twa-practice-answer', $learner, 239);
    expect($this->withHeaders($headers)->postJson("/api/twa/practice/sessions/{$session['id']}/answer", [...$wrong, 'request_id' => (string) Str::uuid()])->status())->not->toBe(429);
    $this->withHeaders($headers)->postJson("/api/twa/practice/sessions/{$session['id']}/answer", [...$wrong, 'request_id' => (string) Str::uuid()])->assertStatus(429)->assertHeader('Retry-After');
    $this->withHeaders($headers)->postJson("/api/twa/practice/sessions/{$session['id']}/start")->assertStatus(429);
    $this->withHeaders($headers)->postJson("/api/twa/practice/sessions/{$session['id']}/replace", ['request_id' => (string) Str::uuid(), 'element_id' => $element, 'reason' => 'audio_unavailable'])->assertStatus(429);
    $this->withHeaders($headers)->getJson("/api/twa/practice/sessions/{$session['id']}")->assertOk();
});

it('gives the audio a bucket of its own: 60 clips a minute, and `twa-api` is not touched by them', function (): void {
    PracticeKit::fake(PracticeMode::Dictation, candidates: 6);
    Storage::fake(FakeEchoMode::AUDIO_DISK);
    [$course] = PracticeKit::course();
    $learner = Learner::factory()->create();
    $headers = PracticeKit::headers($learner);
    $session = $this->withHeaders($headers)->postJson('/api/twa/practice/sessions', ['mode' => 'dictation', 'course' => $course->slug])->assertCreated()->json();

    foreach (range(1, 60) as $_) {
        $this->withHeaders($headers)->get($session['current']['audio_url'])->assertStatus(503); // no file: the limiter does not mind
    }
    $this->withHeaders($headers)->get($session['current']['audio_url'])->assertStatus(429)->assertHeader('Retry-After');

    // 60 clips and a refusal later the general budget is whole.
    $this->withHeaders($headers)->getJson("/api/twa/practice/sessions/{$session['id']}")->assertOk();
    $this->withHeaders($headers)->getJson("/api/twa/practice/hub?course={$course->slug}")->assertOk();
    $this->withHeaders(PracticeKit::headers(Learner::factory()->create()))->get($session['current']['audio_url'])->assertNotFound();
});

// docs/04 A.16: the 429 of a limiter is Laravel's own, OUTSIDE the envelope of A.6 (the way A.17 says it of the battle). The TWA tells it by the
// status (`api/client.ts`: 429 -> `rate_limited`), so there is no `error` key and no code to expect in it.
it('answers the refusal of the limiters of the practice outside the envelope of A.6: 429, Retry-After and the message "Too Many Attempts.", no `error`', function (): void {
    PracticeKit::fake(PracticeMode::Collocation);
    [$course] = PracticeKit::course();
    $learner = Learner::factory()->create();
    $headers = PracticeKit::headers($learner);
    $session = $this->withHeaders($headers)->postJson('/api/twa/practice/sessions', ['mode' => 'collocation', 'course' => $course->slug])->assertCreated()->json();
    $answer = ['request_id' => (string) Str::uuid(), 'element_id' => $session['current']['id'], 'answer' => ['skip' => true]];

    $refused = function (TestResponse $response): void {
        $response->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('message', 'Too Many Attempts.')
            ->assertJsonMissingPath('error');
        expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0);
    };

    // The common bucket (100 a minute) in front of the hub, the session and the answer.
    PracticeKit::exhaust('twa-api', $learner, 100);
    $refused($this->withHeaders($headers)->getJson("/api/twa/practice/hub?course={$course->slug}"));
    PracticeKit::resetLimiters($learner);

    // The ones of the practice itself: opening, answering, the audio (outside `twa-api`).
    PracticeKit::exhaust('twa-practice-open', $learner, 10);
    $refused($this->withHeaders($headers)->postJson('/api/twa/practice/sessions', ['mode' => 'collocation', 'course' => $course->slug]));
    PracticeKit::resetLimiters($learner);

    PracticeKit::exhaust('twa-practice-answer', $learner, 240);
    $refused($this->withHeaders($headers)->postJson("/api/twa/practice/sessions/{$session['id']}/answer", $answer));
    PracticeKit::resetLimiters($learner);

    // The audio asks for `audio/mpeg`, not for JSON (the TWA reads the status of its answer only): a page, not a body to read - the status and the wait are the same.
    PracticeKit::exhaust('twa-practice-audio', $learner, 60);
    $clip = $this->withHeaders([...$headers, 'Accept' => 'audio/mpeg, application/json;q=0.5'])->get("/api/twa/practice/sessions/{$session['id']}/audio/eAAAAAAAAAA");
    $clip->assertStatus(429)->assertHeader('Retry-After');
    expect((int) $clip->headers->get('Retry-After'))->toBeGreaterThan(0);
});
