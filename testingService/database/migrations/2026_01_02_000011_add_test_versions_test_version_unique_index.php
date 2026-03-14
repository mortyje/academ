<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('test_versions', function (Blueprint $table): void {
            $table->unique(['test_id', 'version'], 'test_versions_test_id_version_unique_idx');
        });
    }

    public function down(): void
    {
        Schema::table('test_versions', function (Blueprint $table): void {
            $table->dropUnique('test_versions_test_id_version_unique_idx');
        });
    }
};
