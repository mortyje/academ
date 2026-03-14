<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('course_lessons_projection', function (Blueprint $table): void {
            $table->string('group_id')->nullable()->after('course_id');
            $table->index(['course_id', 'group_id'], 'course_lessons_projection_course_group_idx');
            $table->index('group_id', 'course_lessons_projection_group_idx');
        });
    }

    public function down(): void
    {
        Schema::table('course_lessons_projection', function (Blueprint $table): void {
            $table->dropIndex('course_lessons_projection_course_group_idx');
            $table->dropIndex('course_lessons_projection_group_idx');
            $table->dropColumn('group_id');
        });
    }
};

