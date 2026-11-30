<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One row per recipient of an announcement (docs/41 §3): a learner (`learner_id`, the private chat) OR a group with the bot
 * (`telegram_group_id`); a test send to an administrator has neither (`is_test`). Inserted at launch by ranges with
 * `ON CONFLICT DO NOTHING` on the two unique keys, then taken `pending → sending` by exactly one worker and finished
 * (`sent`, `skipped`, `forbidden`, `failed`, `unknown`) - the mechanics of `poll_deliveries` (docs/35 §1.6а).
 *
 * Indexes, as for the polls - only what the real queries need:
 *  - unique `(broadcast_id, learner_id)` and unique `(broadcast_id, telegram_group_id)` - one delivery per recipient and
 *    broadcast, the conflict targets of the two inserts (NULLs are distinct, so the rows of the other kind and the test rows never
 *    collide); the first also serves every "all rows of a broadcast" read (the totals, the prune, the cascade);
 *  - `(learner_id)`, `(telegram_group_id)` - the cascades of a learner's purge and a group's delete;
 *  - partial `(broadcast_id, id) WHERE status IN ('pending','sending')` - the batches, "is anything left", the sweep. Small: a
 *    finished row leaves it for good.
 * `claimed_at` (the lease / the step to `sending`) is in no index: the lease write is a HOT update.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('broadcast_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('broadcast_id')->constrained('broadcasts')->cascadeOnDelete();
            $table->foreignId('learner_id')->nullable()->constrained('learners')->cascadeOnDelete();
            $table->foreignId('telegram_group_id')->nullable()->constrained('telegram_groups')->cascadeOnDelete();
            // Where the message goes: the learner's telegram_user_id, the group's chat_id, the administrator's own chat.
            $table->bigInteger('chat_id');
            $table->boolean('is_test')->default(false);
            $table->string('locale', 5);
            $table->string('status', 10)->default('pending');
            $table->bigInteger('message_id')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('error_code', 40)->nullable();
            $table->timestamp('claimed_at')->nullable();

            $table->unique(['broadcast_id', 'learner_id']);
            $table->unique(['broadcast_id', 'telegram_group_id']);
            $table->index('learner_id');
            $table->index('telegram_group_id');
        });

        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement("CREATE INDEX broadcast_deliveries_unsent_idx ON broadcast_deliveries (broadcast_id, id) WHERE status IN ('pending','sending')");
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE broadcast_deliveries ADD CONSTRAINT broadcast_deliveries_status_check CHECK (status IN ('pending','sending','sent','skipped','forbidden','failed','unknown'))");
            // A real delivery has exactly one recipient (a learner or a group); a test send has none.
            DB::statement('ALTER TABLE broadcast_deliveries ADD CONSTRAINT broadcast_deliveries_recipient_check CHECK ((learner_id IS NOT NULL)::int + (telegram_group_id IS NOT NULL)::int = CASE WHEN is_test THEN 0 ELSE 1 END)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcast_deliveries');
    }
};
