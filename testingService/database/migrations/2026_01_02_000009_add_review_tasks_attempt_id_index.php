<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('review_tasks', function (Blueprint $table): void {
            $table->index(['attempt_id'], 'review_tasks_attempt_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('review_tasks', function (Blueprint $table): void {
            $table->dropIndex('review_tasks_attempt_id_idx');
        });
    }
};
