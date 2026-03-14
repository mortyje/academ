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

        Schema::table('question_revisions', function (Blueprint $table) use ($driver): void {
            $table->string('theme')->default('general')->after('type');

            if ($driver === 'pgsql') {
                $table->jsonb('tags')->default(DB::raw("'[]'::jsonb"))->after('theme');
            } else {
                $table->json('tags')->default('[]')->after('theme');
            }

            $table->index('theme', 'question_revisions_theme_index');
        });

        DB::table('question_revisions')
            ->whereNull('theme')
            ->update(['theme' => 'general']);

        DB::table('question_revisions')
            ->whereNull('tags')
            ->update(['tags' => json_encode([])]);

        if ($driver === 'pgsql') {
            DB::statement('CREATE INDEX question_revisions_tags_gin_index ON question_revisions USING GIN (tags)');
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS question_revisions_tags_gin_index');
        }

        Schema::table('question_revisions', function (Blueprint $table): void {
            $table->dropIndex('question_revisions_theme_index');
            $table->dropColumn(['theme', 'tags']);
        });
    }
};
