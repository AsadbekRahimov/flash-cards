<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Enums;

/**
 * `learner_lexemes.confirmed_source` (docs/32 §2.2, docs/44 §2.2): where the lexeme was first answered right by a checked answer -
 * `lesson_review` is the one that paid the new word; `lesson_fail` - the wrong first serve of that review (the new word is lost, the lexeme
 * settled); `training` / `game` confirmed it silently (no points: the first right answer of a word outside the review of its lesson, on a
 * due repetition); `legacy` — the one-off backfill of the words learnt before.
 */
enum LexemeConfirmSource: string
{
    case Training = 'training';
    case Game = 'game';
    case LessonReview = 'lesson_review';
    /** The wrong first serve of the review of the lesson: the new word is gone for good (docs/44 §2.2, О4), the lexeme is settled without points. */
    case LessonFail = 'lesson_fail';
    case Legacy = 'legacy';
}
