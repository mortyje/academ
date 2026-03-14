<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('course_lessons_projection', function (Blueprint $table): void {
            $table->string('lesson_id')->primary();
            $table->string('course_id');
            $table->uuid('test_id')->nullable();
            $table->string('type');
            $table->boolean('is_active')->default(true);
            $table->timestampTz('updated_at');
            $table->index('course_id');
            $table->index('test_id');
        });

        Schema::create('outbox_events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('routing_key');
            $table->jsonb('payload');
            $table->string('status')->default('pending');
            $table->timestampTz('created_at');
            $table->timestampTz('sent_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->index(['status', 'created_at']);
        });

        Schema::create('processed_events', function (Blueprint $table): void {
            $table->uuid('event_id')->primary();
            $table->timestampTz('processed_at');
        });

        Schema::create('user_course_restrictions', function (Blueprint $table): void {
            $table->id();
            $table->string('user_id');
            $table->string('course_id');
            $table->boolean('can_start_attempts')->default(true);
            $table->string('reason')->nullable();
            $table->timestampTz('updated_at');
            $table->unique(['user_id', 'course_id']);
        });

        Schema::create('blocked_groups', function (Blueprint $table): void {
            $table->string('group_id')->primary();
            $table->timestampTz('blocked_at');
        });

        Schema::create('deleted_users', function (Blueprint $table): void {
            $table->string('user_id')->primary();
            $table->timestampTz('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deleted_users');
        Schema::dropIfExists('blocked_groups');
        Schema::dropIfExists('user_course_restrictions');
        Schema::dropIfExists('processed_events');
        Schema::dropIfExists('outbox_events');
        Schema::dropIfExists('course_lessons_projection');
    }
};
