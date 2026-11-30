<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Enums;

/**
 * `learner_lexemes.confirmed_source` (docs/32 §2.2, docs/44 §2.2): where the lexeme was first answered right by a checked answer -
 * `lesson_review` is the one that paid the new word; `training` / `game` confirmed it silently (no points: the first right answer of a
 * word outside the review of its lesson); `legacy` — the one-off backfill of the words learnt before.
 */
enum LexemeConfirmSource: string
{
    case Training = 'training';
    case Game = 'game';
    case LessonReview = 'lesson_review';
    case Legacy = 'legacy';
}
