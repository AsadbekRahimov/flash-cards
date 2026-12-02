<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The second half of the practice scoring schema (docs/44 §3.1; review finding 5), everything that must run OUTSIDE the migrator's
 * transaction and is safe to run again:
 *
 *   - `VALIDATE CONSTRAINT` of the CHECKs that 2026_12_01_200001 added `NOT VALID` (PostgreSQL): the scan of the existing rows under a
 *     SHARE UPDATE EXCLUSIVE lock - the answers and the finishes go on - instead of under the ACCESS EXCLUSIVE lock of the ALTER that
 *     added them; a constraint validated already is validated again for nothing (cheap on an already-scanned table, never a failure);
 *   - the partial unique index on the practice credits (`score_credits_practice_session_unique (source_id) WHERE source = 'practice'`),
 *     one session - one credit, built CONCURRENTLY (the journal may hold rows). `IF NOT EXISTS` makes a repeated run a no-op; an index
 *     left INVALID by an interrupted CONCURRENTLY build is dropped and built again.
 *
 * SQLite: the index only (plain CREATE); there are no CHECKs there.
 */
return new class extends Migration
{
    /**
     * CONCURRENTLY and VALIDATE outside a transaction (see the class docblock).
     *
     * @var bool
     */
    public $withinTransaction = false;

    private const PRACTICE_UNIQUE = 'score_credits_practice_session_unique';

    private const CHECKS = [
        'score_credits' => ['score_credits_source_check', 'score_credits_kind_check', 'score_credits_practice_shape_check'],
        'learner_lexemes' => ['learner_lexemes_confirmed_source_check'],
        'learner_score_days' => ['learner_score_days_practice_check'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach (self::CHECKS as $table => $constraints) {
                foreach ($constraints as $constraint) {
                    DB::statement("ALTER TABLE {$table} VALIDATE CONSTRAINT {$constraint}");
                }
            }

            // An index an interrupted CONCURRENTLY build left behind is unusable (`indisvalid = false`): build it again.
            $invalid = DB::scalar(
                'select count(*) from pg_index i join pg_class c on c.oid = i.indexrelid where c.relname = ? and not i.indisvalid',
                [self::PRACTICE_UNIQUE],
            );
            if ((int) $invalid > 0) {
                DB::statement('DROP INDEX '.$this->concurrently().'IF EXISTS '.self::PRACTICE_UNIQUE);
            }
        }

        DB::statement('CREATE UNIQUE INDEX '.$this->concurrently().'IF NOT EXISTS '.self::PRACTICE_UNIQUE." ON score_credits (source_id) WHERE source = 'practice'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX '.$this->concurrently().'IF EXISTS '.self::PRACTICE_UNIQUE);
        // The CHECKs stay (valid or not): 2026_12_01_200001 drops them with its own down().
    }

    private function concurrently(): string
    {
        return DB::getDriverName() === 'pgsql' && DB::connection()->transactionLevel() === 0 ? 'CONCURRENTLY ' : '';
    }
};
