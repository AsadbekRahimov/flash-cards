<?php

declare(strict_types=1);

/*
 * The pure rule of one count of a rating day (docs/32 §3.4, docs/44 §2.2, §3.1): a word credit spends the slot of its kind while the
 * limit holds and gets what is left under the cap of the WORD points; a practice credit spends a session slot (3) while a session earned
 * anything and gets at most `practice_per_session` (20) ON TOP of the cap; the replay rebuilds a day from its credits in order.
 */

use App\Domain\Engagement\DTO\ScoreLimits;
use App\Domain\Engagement\DTO\ScoreRuleVersion;
use App\Domain\Engagement\Enums\ScoreCategory;
use App\Domain\Engagement\Enums\ScoreKind;
use App\Domain\Engagement\Support\ScoreCount;

function sctRules(): ScoreRuleVersion
{
    return new ScoreRuleVersion(
        version: 2,
        startsOn: '2027-01-01',
        points: ['new' => 2, 'review' => 3, 'long' => 5],
        longIntervalDays: 7,
        bestDays: 7,
        limits: [
            'free' => new ScoreLimits(20, 20, 100, 3, 20),
            'pro' => new ScoreLimits(30, 30, 150, 3, 20),
        ],
    );
}

it('pays a practice session its first-try right elements, 20 at most, for the first three sessions that earned anything', function (): void {
    $rules = sctRules();
    $count = new ScoreCount;

    [$a, $count] = $count->add(ScoreKind::Practice, $rules, ScoreCategory::Free, 't1', 12);
    [$b, $count] = $count->add(ScoreKind::Practice, $rules, ScoreCategory::Free, 't2', 27);
    [$z, $count] = $count->add(ScoreKind::Practice, $rules, ScoreCategory::Free, 't3', 0);   // nothing earned: no slot
    [$c, $count] = $count->add(ScoreKind::Practice, $rules, ScoreCategory::Free, 't4', 5);
    [$d, $count] = $count->add(ScoreKind::Practice, $rules, ScoreCategory::Free, 't5', 20);  // the fourth paid session: nothing

    expect([$a, $b, $z, $c, $d])->toBe([12, 20, 0, 5, 0])
        ->and($count->practice)->toBe(37)
        ->and($count->practiceSessions)->toBe(3)
        ->and($count->points)->toBe(37)
        ->and($count->wordPoints())->toBe(0)
        ->and($count->new)->toBe(0)
        ->and($count->cappedAt)->toBeNull();
});

it('bounds the word points by the cap alone: the practice sits on top, and the cap is reached by the words', function (): void {
    $rules = sctRules();
    $count = new ScoreCount(points: 158, new: 20, review: 10, practice: 60, practiceSessions: 3);

    [$two, $after] = $count->add(ScoreKind::Long, $rules, ScoreCategory::Free, 't1');
    [$zero, $capped] = $after->add(ScoreKind::Review, $rules, ScoreCategory::Free, 't2');

    expect($two)->toBe(2)
        ->and($after->points)->toBe(160)
        ->and($after->wordPoints())->toBe(100)
        ->and($after->long)->toBe(1)
        ->and($after->cappedAt)->toBe('t1')
        ->and($zero)->toBe(0)
        ->and($capped->review)->toBe(12) // the slot is spent even at the cap
        ->and($capped->points)->toBe(160)
        ->and($capped->cappedAt)->toBe('t1');

    // A practice credit on a capped day still pays: its own limit, not the cap.
    $fresh = new ScoreCount(points: 100, new: 20, review: 20, cappedAt: 'cap');
    [$added, $with] = $fresh->add(ScoreKind::Practice, $rules, ScoreCategory::Free, 't3', 20);
    expect($added)->toBe(20)
        ->and($with->points)->toBe(120)
        ->and($with->wordPoints())->toBe(100)
        ->and($with->cappedAt)->toBe('cap');
});

it('spends a word slot while the limit holds and never past it, by the category', function (): void {
    $rules = sctRules();
    $free = new ScoreCount(points: 40, new: 20);
    $pro = new ScoreCount(points: 40, new: 20);

    [$f, $freeAfter] = $free->add(ScoreKind::New, $rules, ScoreCategory::Free, 't');
    [$p, $proAfter] = $pro->add(ScoreKind::New, $rules, ScoreCategory::Pro, 't');

    expect($f)->toBe(0)->and($freeAfter)->toBe($free)
        ->and($p)->toBe(2)->and($proAfter->new)->toBe(21)->and($proAfter->points)->toBe(42);
});

it('replays a day from its credits in order, the practice with its raw points', function (): void {
    $rules = sctRules();
    $credits = [
        ['kind' => ScoreKind::New, 'at' => 't1'],
        ['kind' => ScoreKind::Practice, 'at' => 't2', 'raw' => 25],
        ['kind' => ScoreKind::Long, 'at' => 't3'],
        ['kind' => ScoreKind::Practice, 'at' => 't4', 'raw' => 8],
        ['kind' => ScoreKind::Practice, 'at' => 't5', 'raw' => 9],
        ['kind' => ScoreKind::Practice, 'at' => 't6', 'raw' => 15], // the fourth session: 0
        ['kind' => ScoreKind::Practice, 'at' => 't7'],              // a word credit's shape by mistake: nothing
    ];

    [$added, $count] = ScoreCount::replay($credits, $rules, ScoreCategory::Free);

    expect($added)->toBe([2, 20, 5, 8, 9, 0, 0])
        ->and($count->points)->toBe(44)
        ->and($count->practice)->toBe(37)
        ->and($count->practiceSessions)->toBe(3)
        ->and($count->wordPoints())->toBe(7)
        ->and($count->new)->toBe(1)
        ->and($count->review)->toBe(1)
        ->and($count->long)->toBe(1);
});
