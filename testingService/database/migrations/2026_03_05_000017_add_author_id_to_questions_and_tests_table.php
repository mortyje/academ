<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table): void {
            $table->string('author_id')->nullable()->index();
        });

        Schema::table('tests', function (Blueprint $table): void {
            $table->string('author_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table): void {
            $table->dropColumn('author_id');
        });

        Schema::table('tests', function (Blueprint $table): void {
            $table->dropColumn('author_id');
        });
    }
};
