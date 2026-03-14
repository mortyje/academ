<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('review_tasks', function (Blueprint $table): void {
            $table->index(['status', 'claimed_by'], 'review_tasks_status_claimed_by_idx');
        });
    }

    public function down(): void
    {
        Schema::table('review_tasks', function (Blueprint $table): void {
            $table->dropIndex('review_tasks_status_claimed_by_idx');
        });
    }
};
