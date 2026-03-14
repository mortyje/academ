<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        Schema::table('test_versions', function (Blueprint $table) use ($driver): void {
            if ($driver === 'pgsql') {
                $table->jsonb('themes')->default(DB::raw("'[]'::jsonb"))->after('settings');
                $table->jsonb('tags')->default(DB::raw("'[]'::jsonb"))->after('themes');
            } else {
                $table->json('themes')->default('[]')->after('settings');
                $table->json('tags')->default('[]')->after('themes');
            }
        });

        DB::table('test_versions')
            ->whereNull('themes')
            ->update(['themes' => json_encode([])]);

        DB::table('test_versions')
            ->whereNull('tags')
            ->update(['tags' => json_encode([])]);
    }

    public function down(): void
    {
        Schema::table('test_versions', function (Blueprint $table): void {
            $table->dropColumn(['themes', 'tags']);
        });
    }
};
