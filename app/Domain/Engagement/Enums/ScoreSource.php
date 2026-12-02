<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Enums;

/**
 * `score_credits.source` (docs/32 §2.5, docs/44 §3.1): where the credited answer was given; `source_id` is the training session
 * (`training`, `group_lesson`, `lesson_review`), the run (`game`) or the practice session (`practice`).
 */
enum ScoreSource: string
{
    case Training = 'training';
    case GroupLesson = 'group_lesson';
    case Game = 'game';
    /** The review of the lesson just studied (step 2 of the day plan, docs/06 §15): the only source that pays a new word (docs/44 §2.2). */
    case LessonReview = 'lesson_review';
    /** A finished practice session (docs/44 §2.2, §3.2): one credit per session, no lexeme. */
    case Practice = 'practice';
}
