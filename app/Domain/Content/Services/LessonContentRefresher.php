<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Content\DTO\CourseRecountReport;
use App\Domain\Learning\Services\LearningCache;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Word;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Keeps derived data in step after a word was added or its `is_active` flag moved in the admin
 * panel: the cached lesson word count and the course's denormalised `words_count`.
 * (The importer does the same on its own in its bulk path.) {@see refreshAll()} is the repair
 * for the figures that drifted anyway.
 */
#[Scoped]
final class LessonContentRefresher
{
    public function __construct(
        private readonly LearningCache $cache,
        private readonly CoursePublisher $publisher,
        private readonly WordAudioService $audio,
        private readonly CourseCatalogService $catalog,
        private readonly WordAudioScheduler $scheduler,
        private readonly LexemeCatalog $lexemes,
    ) {}

    /**
     * A word was added in the admin panel (call it after the save): the lesson cache and the course counter follow
     * ({@see wordChanged()}), and the audio of the word is queued after the commit - not for a word that is switched off or
     * belongs to a learner's own deck ({@see WordAudioScheduler::wordCreated()}, docs/26 §5.6). The word is linked to the
     * catalog of lexemes ({@see LexemeCatalog::syncFor()}, docs/32 §2.1).
     */
    public function wordCreated(Word $word): void
    {
        $this->lexemes->syncFor($word);
        $this->wordChanged($word);
        $this->scheduler->wordCreated($word);
    }

    /**
     * Call it AFTER the edit has been written (the panel runs the word's own UPDATE as a single statement, outside
     * a transaction): the lesson cache is dropped and the course is recounted in a short transaction of its own that
     * takes the course row first ({@see CoursePublisher::lockForWriting()}), like the other writers of one course
     * (docs/13 section 3, rule 7). Without the lock the COUNT here could run while an import of the same course holds
     * its words uncommitted and write a figure that lacks them over the import's own after its commit.
     */
    public function wordChanged(Word $word): void
    {
        $lesson = $word->lesson()->with('stage.course')->first();
        if ($lesson === null) {
            return;
        }

        $this->cache->forgetLesson($lesson);

        $course = $lesson->stage?->course;
        if ($course === null) {
            return;
        }

        DB::transaction(function () use ($course): void {
            $locked = $this->publisher->lockForWriting($course);

            if ($locked !== null) { // null: the course was deleted meanwhile
                $this->publisher->recount($locked);
            }
        });
    }

    /**
     * A word was edited in the admin panel (call it right after the save, while `wasChanged()` still tells what moved):
     * a new English text drops the pre-generated audio and voices the new one, a new example does the same for the audio of the
     * example ({@see WordAudioService::exampleChanged()}, docs/26 §5.7); a moved `word`, `translation` or `is_active`
     * drops the lesson cache (its pool of distractors holds both texts) after the commit, and `is_active` also recounts
     * the course ({@see wordChanged()}). A new English text also moves the word to the lexeme of the new spelling
     * ({@see LexemeCatalog::syncFor()}, docs/32 §2.1).
     */
    public function wordEdited(Word $word): void
    {
        if ($word->wasChanged('word')) {
            $this->lexemes->syncFor($word);
            $this->audio->textChanged($word);
        }
        if ($word->wasChanged('example')) {
            $this->audio->exampleChanged($word);
        }

        if ($word->wasChanged('is_active')) {
            $this->wordChanged($word);

            return;
        }

        if ($word->wasChanged(['word', 'translation'])) {
            $lessonId = (int) $word->lesson_id;
            DB::afterCommit(fn () => $this->cache->forgetLessonId($lessonId));
        }
    }

    /**
     * Brings every derived figure of the content back in step with the words (`php artisan courses:recount-words`):
     * `courses.words_count` of EVERY course - the decks of learners are courses, archived ones too - through
     * {@see CoursePublisher::recount()}, the cached active-word count of every lesson and the cached tree of every platform course. Every path that changes
     * words keeps these figures up to date; this is the repair for rows that drifted anyway (a path that forgot,
     * a restored dump, hand-made SQL), and what a deploy runs after the migrations because `words_count` is the
     * `total` of `GET /courses` (docs/03 §6). Idempotent: a second run corrects nothing - and writes nothing: a course
     * whose figure is right is only counted (one read), so `updated_at` of the courses does not move on every deploy.
     *
     * Safe to run beside the writers of a course: a course that needs a correction is recounted in a short transaction
     * of its own that takes the course row first ({@see CoursePublisher::lockForWriting()}), so a run that meets an
     * import waits for its commit and counts afterwards instead of overwriting the figure with a count that misses
     * the import. (A course found right on the first, unlocked count is skipped: an import still in flight writes
     * its own figure when it commits.)
     */
    public function refreshAll(): CourseRecountReport
    {
        $checked = 0;
        /** @var list<array{id:int, slug:string, from:int, to:int}> $changes */
        $changes = [];

        Course::query()->orderBy('id')->chunkById(200, function (Collection $courses) use (&$checked, &$changes): void {
            foreach ($courses as $course) {
                $checked++;
                if ($this->publisher->countActiveWords($course) === $course->words_count) {
                    // Words may have moved between lessons at the same total: the cached tree is stale anyway.
                    if (! $course->isLearnerOwned()) {
                        $this->catalog->forgetCourseTree($course->id);
                    }

                    continue;
                }

                DB::transaction(function () use ($course, &$changes): void {
                    $locked = $this->publisher->lockForWriting($course);
                    if ($locked === null) {
                        return; // deleted since the chunk was read
                    }

                    $from = $locked->words_count;
                    $this->publisher->recount($locked);

                    if ($locked->words_count !== $from) {
                        $changes[] = ['id' => $locked->id, 'slug' => $locked->slug, 'from' => $from, 'to' => $locked->words_count];
                    }
                });
            }
        });

        $lessons = 0;
        Lesson::query()->select('id')->chunkById(1000, function (Collection $chunk) use (&$lessons): void {
            foreach ($chunk as $lesson) {
                $this->cache->forgetLesson($lesson);
                $lessons++;
            }
        });

        return new CourseRecountReport($checked, $changes, $lessons);
    }
}
