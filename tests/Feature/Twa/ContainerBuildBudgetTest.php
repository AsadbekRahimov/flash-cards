<?php

declare(strict_types=1);

/*
 * The container builds each domain service ONCE per request (docs/21 §3.5): the stateless ones are #[Scoped], so a consumer takes the
 * instance of the request instead of building its own copy of the whole subtree of the dependencies. A class built twice is a class
 * that lost its attribute (or got a state and has to be told apart from the rest below).
 */

use App\Domain\Engagement\Services\Scoring\ScoreRules;
use App\Domain\Twa\Services\JwtService;
use App\Models\Learner;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Classes with a mutable property (a memo): the codemod of #[Scoped] skipped them on purpose, a second copy is a second memo.
 *
 * @var list<class-string>
 */
const CONTAINER_BUDGET_STATEFUL = [
    ScoreRules::class, // $parsed: the parsed versions of leagues.scoring
];

it('builds no domain class twice for GET /api/twa/me', function (): void {
    $learner = Learner::factory()->onboarded()->create();
    $headers = ['Authorization' => 'Bearer '.app(JwtService::class)->issue($learner->id)['token']];

    $built = [];
    app()->resolving(function (mixed $object) use (&$built): void {
        if (is_object($object) && str_starts_with($object::class, 'App\\Domain\\')) {
            $built[$object::class] = ($built[$object::class] ?? 0) + 1;
        }
    });

    $this->withHeaders($headers)->getJson('/api/twa/me')->assertOk();

    $twice = array_diff_key(array_filter($built, fn (int $times): bool => $times > 1), array_flip(CONTAINER_BUDGET_STATEFUL));
    expect($built)->not->toBe([])
        ->and($twice)->toBe([], 'Built more than once in a request (add #[Scoped] to the class): '.json_encode($twice));
});
