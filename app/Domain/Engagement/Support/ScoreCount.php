<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Support;

use App\Domain\Engagement\DTO\ScoreRuleVersion;
use App\Domain\Engagement\Enums\ScoreCategory;
use App\Domain\Engagement\Enums\ScoreKind;
use App\Domain\Engagement\Services\Scoring\ScoreCorrectionService;
use App\Domain\Engagement\Services\Scoring\WordScoreService;
use App\Models\LearnerScoreDay;

/**
 * One count (weekly or monthly) of a rating day (docs/32 §3.4, docs/44 §3.1) as a value, and the pure rule that adds one credit to it -
 * shared by the answer ({@see WordScoreService}), the finish of a practice session and the correction of a day
 * ({@see ScoreCorrectionService}, which replays the credits of the day that are not voided, in the order of their ids). No statement,
 * no clock: the caller passes the moment the credit happened.
 *
 *   - `points` is the whole of the count - the word points and the practice points together - and is what the tables of the week, the
 *     month and "all time" sum;
 *   - a WORD credit (new / review / long): the slot of the kind (`new` / repetitions: `review` and `long` share one) is spent while the
 *     category's limit is not reached - even when the cap leaves 0 points ("the first suitable answers up to the limit", docs/28);
 *     past the limit nothing changes. The points are what is left under the day cap of the WORD points (98 of 100 and a 5 → +2): the
 *     practice points do not eat the cap and the cap does not bound them (docs/44 §2.2, owner's decision О2). `long` counts the lexemes
 *     whose long repetition really added points; `cappedAt` is the moment the word points first reached the cap (kept once set);
 *   - a PRACTICE credit (`raw` = the first-try right elements of the finished session): a slot of `practiceSessions` while the
 *     category's limit of paid sessions is not reached - a session that earned nothing takes no slot - and `min(raw,
 *     practicePerSession)` points; past the limit nothing changes (the session is journaled with 0).
 */
final readonly class ScoreCount
{
    public function __construct(
        public int $points = 0,
        public int $new = 0,
        public int $review = 0,
        public int $long = 0,
        public ?string $cappedAt = null,
        public int $practice = 0,
        public int $practiceSessions = 0,
    ) {}

    /** One count (`week` or `month`) of a day row as a value. */
    public static function fromDayRow(LearnerScoreDay $row, string $prefix): self
    {
        return new self(
            points: (int) $row->getAttribute("{$prefix}_points"),
            new: (int) $row->getAttribute("{$prefix}_new"),
            review: (int) $row->getAttribute("{$prefix}_review"),
            long: (int) $row->getAttribute("{$prefix}_long"),
            cappedAt: $row->getAttribute("{$prefix}_capped_at") === null ? null : 'set',
            practice: (int) $row->getAttribute("{$prefix}_practice"),
            practiceSessions: (int) $row->getAttribute("{$prefix}_practice_sessions"),
        );
    }

    /** The word points of the count: everything but the practice. */
    public function wordPoints(): int
    {
        return $this->points - $this->practice;
    }

    /**
     * The count after one credit of `$kind` at `$at` (a stored timestamp) under the rules and the category of the period.
     *
     * @param  int|null  $raw  a practice credit: the first-try right elements of the session (ignored for a word credit)
     * @return array{0: int, 1: self} the points the credit added, the count after it
     */
    public function add(ScoreKind $kind, ScoreRuleVersion $rules, ScoreCategory $category, string $at, ?int $raw = null): array
    {
        $limits = $rules->limitsFor($category);

        if ($kind === ScoreKind::Practice) {
            $raw = max(0, (int) $raw);
            if ($raw === 0 || $this->practiceSessions >= $limits->practiceSessions) {
                return [0, $this];
            }
            $added = min($raw, $limits->practicePerSession);

            return [$added, new self(
                points: $this->points + $added,
                new: $this->new,
                review: $this->review,
                long: $this->long,
                cappedAt: $this->cappedAt,
                practice: $this->practice + $added,
                practiceSessions: $this->practiceSessions + 1,
            )];
        }

        $isNew = $kind === ScoreKind::New;

        if (($isNew ? $this->new : $this->review) >= ($isNew ? $limits->new : $limits->review)) {
            return [0, $this];
        }

        $added = min($rules->pointsFor($kind), max(0, $limits->dayCap - $this->wordPoints()));
        $words = $this->wordPoints() + $added;

        return [$added, new self(
            points: $this->points + $added,
            new: $this->new + ($isNew ? 1 : 0),
            review: $this->review + ($isNew ? 0 : 1),
            long: $this->long + ($kind === ScoreKind::Long && $added > 0 ? 1 : 0),
            cappedAt: $this->cappedAt ?? ($words >= $limits->dayCap ? $at : null),
            practice: $this->practice,
            practiceSessions: $this->practiceSessions,
        )];
    }

    /**
     * The count of a day rebuilt from its credits, oldest first: what each one adds and the count at the end.
     *
     * @param  list<array{kind: ScoreKind, at: string, raw?: int|null}>  $credits  in the order of their ids (`raw` - of a practice credit)
     * @return array{0: list<int>, 1: self} the points of every credit (same order), the count after the last
     */
    public static function replay(array $credits, ScoreRuleVersion $rules, ScoreCategory $category): array
    {
        $count = new self;
        $added = [];
        foreach ($credits as $credit) {
            [$points, $count] = $count->add($credit['kind'], $rules, $category, $credit['at'], $credit['raw'] ?? null);
            $added[] = $points;
        }

        return [$added, $count];
    }
}
