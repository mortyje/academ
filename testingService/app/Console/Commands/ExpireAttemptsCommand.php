<?php

namespace App\Console\Commands;

use App\Services\AttemptService;
use Illuminate\Console\Command;

class ExpireAttemptsCommand extends Command
{
    protected $signature = 'attempts:expire {--limit=100 : Max attempts to process in one run}';

    protected $description = 'Auto-submit expired in-progress attempts';

    public function handle(AttemptService $attemptService): int
    {
        $processed = $attemptService->submitExpiredAttempts((int) $this->option('limit'));

        $this->info("Expired attempts processed: $processed");

        return self::SUCCESS;
    }
}
