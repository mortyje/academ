<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement(
            "create index attempts_expires_at_in_progress_idx on attempts (expires_at) where status = 'in_progress'"
        );
    }

    public function down(): void
    {
        DB::statement('drop index if exists attempts_expires_at_in_progress_idx');
    }
};
