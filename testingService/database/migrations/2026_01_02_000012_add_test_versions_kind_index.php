<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('test_versions', function (Blueprint $table): void {
            $table->index(['kind'], 'test_versions_kind_idx');
        });
    }

    public function down(): void
    {
        Schema::table('test_versions', function (Blueprint $table): void {
            $table->dropIndex('test_versions_kind_idx');
        });
    }
};
