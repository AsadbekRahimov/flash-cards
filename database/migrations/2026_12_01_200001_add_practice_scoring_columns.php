<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The rules change of 2026-11-30 (docs/44 §3.1): the points of finished practice sessions and the new word paid by the review of the
 * lesson - the ONE migration of tasks T2–T4:
 *
 *   learner_score_days   + the practice of each count (`week_practice_sessions` / `week_practice`, the same for the month) and the raw
 *                          facts (`practice_count`, `practice_raw`). `week_points` / `month_points` stay the WHOLE of the day (words and
 *                          practice): the tables of the week, the month and "all time" read them as before;
 *   score_credits        `lexeme_id` and `word_id` nullable (a practice credit has no word), `source` widened to 16 for `lesson_review`
 *                          (13 chars), `kind` to 8 for `practice`, + `raw_points` (the first-try right elements of a session; NULL on a word
 *                          credit, whose points follow from its kind), the CHECKs widened, and a partial unique index on `source_id` of
 *                          the practice credits: one session - one credit, the database's guarantee behind the lock of the session;
 *   learner_lexemes      `confirmed_source` widened to 16 for `lesson_review`;
 *   practice_sessions    + `rating_earned` / `rating_week` / `rating_month` (the summary of a finished session without a read of the
 *                          journal; NULL = never settled: before this release, points off, expired).
 *
 * PostgreSQL: `ADD COLUMN … DEFAULT` and the widening of a varchar touch the catalog only (no rewrite, no index on the new columns - the
 * UPDATE of a day row stays HOT); the partial unique index is built CONCURRENTLY outside the migrator's transaction (the journal may hold
 * rows). SQLite does not enforce varchar lengths, so the widening is skipped there; the NOT NULL of `lexeme_id` / `word_id` is edited in
 * the stored definition of the table (the documented way; the rebuild Laravel would do inside a transaction drops the rows of the
 * tables that reference it - see 2026_10_28_400001).
 *
 * down(): the rows the narrower shape cannot hold are folded first (`practice` credits deleted, `lesson_review` sources turned into
 * `training`), then everything is put back as 2026_11_25_300004 / 300101 left it.
 */
return new class extends Migration
{
    /**
     * CONCURRENTLY is incompatible with the migrator's transaction.
     *
     * @var bool
     */
    public $withinTransaction = false;

    private const PRACTICE_UNIQUE = 'score_credits_practice_session_unique';

    private const DAY_COLUMNS = ['practice_count', 'practice_raw', 'week_practice_sessions', 'week_practice', 'month_practice_sessions', 'month_practice'];

    private const SESSION_COLUMNS = ['rating_earned', 'rating_week', 'rating_month'];

    public function up(): void
    {
        Schema::table('learner_score_days', function (Blueprint $table): void {
            foreach (self::DAY_COLUMNS as $column) {
                $table->smallInteger($column)->default(0);
            }
        });

        Schema::table('score_credits', function (Blueprint $table): void {
            $table->smallInteger('raw_points')->nullable();
        });
        $this->allowNullWord(true);

        Schema::table('practice_sessions', function (Blueprint $table): void {
            foreach (self::SESSION_COLUMNS as $column) {
                $table->smallInteger($column)->nullable();
            }
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE score_credits ALTER COLUMN source TYPE varchar(16)');
            DB::statement('ALTER TABLE score_credits ALTER COLUMN kind TYPE varchar(8)');
            DB::statement('ALTER TABLE learner_lexemes ALTER COLUMN confirmed_source TYPE varchar(16)');

            DB::statement('ALTER TABLE score_credits DROP CONSTRAINT IF EXISTS score_credits_source_check');
            DB::statement("ALTER TABLE score_credits ADD CONSTRAINT score_credits_source_check CHECK (source IN ('training','group_lesson','game','lesson_review','practice'))");
            DB::statement('ALTER TABLE score_credits DROP CONSTRAINT IF EXISTS score_credits_kind_check');
            DB::statement("ALTER TABLE score_credits ADD CONSTRAINT score_credits_kind_check CHECK (kind IN ('new','review','long','practice'))");
            DB::statement('ALTER TABLE score_credits DROP CONSTRAINT IF EXISTS score_credits_practice_shape_check');
            // A practice credit has no word and carries its raw points; a word credit has its lexeme.
            DB::statement("ALTER TABLE score_credits ADD CONSTRAINT score_credits_practice_shape_check CHECK ((source = 'practice') = (lexeme_id IS NULL) AND (source <> 'practice' OR raw_points IS NOT NULL))");
            DB::statement('ALTER TABLE learner_lexemes DROP CONSTRAINT IF EXISTS learner_lexemes_confirmed_source_check');
            DB::statement("ALTER TABLE learner_lexemes ADD CONSTRAINT learner_lexemes_confirmed_source_check CHECK (confirmed_source IN ('training','game','lesson_review','legacy'))");
            DB::statement('ALTER TABLE learner_score_days DROP CONSTRAINT IF EXISTS learner_score_days_practice_check');
            DB::statement('ALTER TABLE learner_score_days ADD CONSTRAINT learner_score_days_practice_check CHECK (week_practice >= 0 AND week_practice <= week_points AND month_practice >= 0 AND month_practice <= month_points)');
        }

        DB::statement('DROP INDEX '.$this->concurrently().'IF EXISTS '.self::PRACTICE_UNIQUE);
        DB::statement('CREATE UNIQUE INDEX '.$this->concurrently().self::PRACTICE_UNIQUE." ON score_credits (source_id) WHERE source = 'practice'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX '.$this->concurrently().'IF EXISTS '.self::PRACTICE_UNIQUE);

        // What the narrower shape cannot hold.
        DB::table('score_credits')->where('source', 'practice')->delete();
        DB::table('score_credits')->where('source', 'lesson_review')->update(['source' => 'training']);
        DB::table('learner_lexemes')->where('confirmed_source', 'lesson_review')->update(['confirmed_source' => 'training']);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE learner_score_days DROP CONSTRAINT IF EXISTS learner_score_days_practice_check');
            DB::statement('ALTER TABLE score_credits DROP CONSTRAINT IF EXISTS score_credits_practice_shape_check');
            DB::statement('ALTER TABLE score_credits DROP CONSTRAINT IF EXISTS score_credits_source_check');
            DB::statement("ALTER TABLE score_credits ADD CONSTRAINT score_credits_source_check CHECK (source IN ('training','group_lesson','game'))");
            DB::statement('ALTER TABLE score_credits DROP CONSTRAINT IF EXISTS score_credits_kind_check');
            DB::statement("ALTER TABLE score_credits ADD CONSTRAINT score_credits_kind_check CHECK (kind IN ('new','review','long'))");
            DB::statement('ALTER TABLE learner_lexemes DROP CONSTRAINT IF EXISTS learner_lexemes_confirmed_source_check');
            DB::statement("ALTER TABLE learner_lexemes ADD CONSTRAINT learner_lexemes_confirmed_source_check CHECK (confirmed_source IN ('training','game','legacy'))");

            DB::statement('ALTER TABLE score_credits ALTER COLUMN source TYPE varchar(12)');
            DB::statement('ALTER TABLE score_credits ALTER COLUMN kind TYPE varchar(6)');
            DB::statement('ALTER TABLE learner_lexemes ALTER COLUMN confirmed_source TYPE varchar(8)');
        }

        Schema::table('practice_sessions', function (Blueprint $table): void {
            $table->dropColumn(self::SESSION_COLUMNS);
        });

        $this->allowNullWord(false);
        Schema::table('score_credits', function (Blueprint $table): void {
            $table->dropColumn('raw_points');
        });

        Schema::table('learner_score_days', function (Blueprint $table): void {
            $table->dropColumn(self::DAY_COLUMNS);
        });
    }

    /** `score_credits.lexeme_id` and `word_id` nullable or NOT NULL again. */
    private function allowNullWord(bool $allow): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->editSqliteDefinition($allow);

            return;
        }

        $null = $allow ? 'DROP NOT NULL' : 'SET NOT NULL';
        DB::statement("ALTER TABLE score_credits ALTER COLUMN lexeme_id {$null}");
        DB::statement("ALTER TABLE score_credits ALTER COLUMN word_id {$null}");
    }

    /** Adds or removes `not null` of `lexeme_id` and `word_id` in the stored `CREATE TABLE` text of `score_credits` (SQLite only). */
    private function editSqliteDefinition(bool $allowNull): void
    {
        $definition = (string) DB::scalar("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'score_credits'");
        $edited = $definition;
        foreach (['lexeme_id', 'word_id'] as $column) {
            $edited = preg_replace('/("'.$column.'" integer)( not null)?/', '$1'.($allowNull ? '' : ' not null'), $edited, 1, $found);
            if ($edited === null || $found !== 1) {
                throw new RuntimeException("The definition of the sqlite table \"score_credits\" has no \"{$column}\" integer column to edit.");
            }
        }
        if ($edited === $definition) {
            return; // already in the wanted shape (a retry after an interrupted run)
        }

        DB::transaction(function () use ($edited): void {
            $version = (int) DB::scalar('PRAGMA schema_version');
            DB::statement('PRAGMA writable_schema = ON');
            try {
                DB::update("UPDATE sqlite_master SET sql = ? WHERE type = 'table' AND name = 'score_credits'", [$edited]);
                // The new version makes every connection read the definition again.
                DB::statement('PRAGMA schema_version = '.($version + 1));
            } finally {
                DB::statement('PRAGMA writable_schema = OFF');
            }
        });
    }

    private function concurrently(): string
    {
        return DB::getDriverName() === 'pgsql' && DB::connection()->transactionLevel() === 0 ? 'CONCURRENTLY ' : '';
    }
};
