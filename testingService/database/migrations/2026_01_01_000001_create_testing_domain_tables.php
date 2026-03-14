<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('status');
            $table->uuid('current_draft_revision_id')->nullable();
            $table->uuid('current_published_revision_id')->nullable();
            $table->unsignedInteger('published_revision')->default(0);
            $table->timestamps();
        });

        Schema::create('question_revisions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('question_id');
            $table->string('kind');
            $table->unsignedInteger('revision')->nullable();
            $table->text('prompt');
            $table->string('type');
            $table->jsonb('options');
            $table->jsonb('correct_indices');
            $table->text('explanation')->nullable();
            $table->timestamps();

            $table->foreign('question_id')->references('id')->on('questions')->cascadeOnDelete();
            $table->unique(['question_id', 'kind', 'revision']);
        });

        Schema::create('tests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('status');
            $table->uuid('current_draft_version_id')->nullable();
            $table->uuid('current_published_version_id')->nullable();
            $table->unsignedInteger('published_version')->default(0);
            $table->timestamps();
        });

        Schema::create('test_versions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('test_id');
            $table->string('kind');
            $table->unsignedInteger('version')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedInteger('time_limit_sec')->nullable();
            $table->jsonb('items');
            $table->jsonb('settings');
            $table->decimal('max_score', 10, 2)->default(0);
            $table->timestamps();

            $table->foreign('test_id')->references('id')->on('tests')->cascadeOnDelete();
            $table->unique(['test_id', 'kind', 'version']);
        });

        Schema::create('attempts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('user_id');
            $table->string('lesson_id')->nullable();
            $table->string('group_id')->nullable();
            $table->uuid('test_id');
            $table->uuid('test_version_id');
            $table->unsignedInteger('version');
            $table->string('context_key');
            $table->string('status');
            $table->timestampTz('started_at');
            $table->timestampTz('expires_at');
            $table->timestampTz('submitted_at')->nullable();
            $table->decimal('score_auto', 10, 2)->default(0);
            $table->decimal('score_total', 10, 2)->default(0);
            $table->decimal('max_score', 10, 2)->default(0);
            $table->unsignedInteger('needs_review_count')->default(0);
            $table->jsonb('snapshot_items');
            $table->timestamps();

            $table->foreign('test_id')->references('id')->on('tests')->restrictOnDelete();
            $table->foreign('test_version_id')->references('id')->on('test_versions')->restrictOnDelete();
            $table->unique(['context_key', 'status'], 'attempt_unique_in_progress_context');
            $table->index('context_key');
        });

        Schema::create('attempt_answers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('attempt_id');
            $table->jsonb('answers');
            $table->timestamps();

            $table->foreign('attempt_id')->references('id')->on('attempts')->cascadeOnDelete();
            $table->unique('attempt_id');
        });

        Schema::create('attempt_result_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('attempt_id');
            $table->string('item_id');
            $table->decimal('weight', 10, 2);
            $table->jsonb('selected_option_ids')->nullable();
            $table->jsonb('correct_option_ids')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('score_awarded', 10, 2)->default(0);
            $table->decimal('max_score', 10, 2)->default(0);
            $table->string('status');
            $table->text('answer_text')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->foreign('attempt_id')->references('id')->on('attempts')->cascadeOnDelete();
            $table->unique(['attempt_id', 'item_id']);
        });

        Schema::create('review_tasks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('attempt_id');
            $table->string('item_id');
            $table->string('group_id')->nullable();
            $table->string('status');
            $table->string('claimed_by')->nullable();
            $table->timestampTz('graded_at')->nullable();
            $table->timestamps();

            $table->foreign('attempt_id')->references('id')->on('attempts')->cascadeOnDelete();
            $table->index(['group_id', 'status', 'id']);
            $table->unique(['attempt_id', 'item_id']);
        });

        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('scope');
            $table->string('idempotency_key');
            $table->string('request_hash');
            $table->jsonb('response');
            $table->unsignedSmallInteger('status_code');
            $table->timestamps();

            $table->unique(['scope', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('review_tasks');
        Schema::dropIfExists('attempt_result_items');
        Schema::dropIfExists('attempt_answers');
        Schema::dropIfExists('attempts');
        Schema::dropIfExists('test_versions');
        Schema::dropIfExists('tests');
        Schema::dropIfExists('question_revisions');
        Schema::dropIfExists('questions');
    }
};
