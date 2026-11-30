<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Announcements from /admin (docs/41 §3): one row per announcement - the administrator's own message (`text` {ru, uz}, an optional
 * picture whose `image_file_id` Telegram learns at the first send, one optional URL `button`) or a channel post forwarded as it is
 * (`source_*`). Sent to the learners' private chats (`to_learners`, the audience snapshot in `audience` in the shape of a poll's)
 * and/or to the groups with the bot (`to_groups`). `recipient_count` NULL on a `sending` row = the insert of the launch did not
 * finish (`broadcasts:sweep` resumes it). `totals` is the snapshot of the delivery statuses written by `broadcasts:prune` before it
 * deletes the rows. A small table (tens of rows a year): no index but the primary key; the user FKs survive a user's delete.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('broadcasts', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 120);
            $table->string('kind', 10)->default('message');
            $table->jsonb('text')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('image_file_id', 255)->nullable();
            $table->jsonb('button')->nullable();
            $table->string('source_url', 255)->nullable();
            $table->string('source_chat', 64)->nullable();
            $table->bigInteger('source_message_id')->nullable();
            $table->bigInteger('source_chat_id')->nullable();
            $table->boolean('to_learners')->default(true);
            $table->boolean('to_groups')->default(false);
            $table->jsonb('audience');
            $table->string('status', 10)->default('draft');
            $table->timestamp('launched_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('launched_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('recipient_count')->nullable();
            $table->jsonb('totals')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE broadcasts ADD CONSTRAINT broadcasts_status_check CHECK (status IN ('draft','sending','sent','cancelled'))");
            DB::statement("ALTER TABLE broadcasts ADD CONSTRAINT broadcasts_kind_check CHECK (kind IN ('message','forward'))");
            DB::statement('ALTER TABLE broadcasts ADD CONSTRAINT broadcasts_recipients_check CHECK (to_learners OR to_groups)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcasts');
    }
};
