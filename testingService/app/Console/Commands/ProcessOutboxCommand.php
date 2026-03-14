<?php

namespace App\Console\Commands;

use App\Models\OutboxEvent;
use App\Services\Events\PublisherService;
use Exception;
use Illuminate\Console\Command;

class ProcessOutboxCommand extends Command
{
    protected $signature = 'outbox:process {--limit=100}';
    protected $description = 'Publish pending outbox events to RabbitMQ';

    public function __construct(
        private readonly PublisherService $publisher,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $limit = (int) $this->option('limit');
        $retryLimit = (int) config('rabbitmq.retry_limit');

        OutboxEvent::query()
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->limit($limit)
            ->get()
            ->each(function (OutboxEvent $event) use ($retryLimit): void {
                try {
                    $this->publisher->publish($event);
                    $event->update([
                        'status' => 'sent',
                        'sent_at' => now(),
                        'attempts' => $event->attempts + 1,
                        'last_error' => null,
                    ]);
                } catch (Exception $exception) {
                    $attempts = $event->attempts + 1;
                    $event->update([
                        'status' => $attempts >= $retryLimit ? 'failed' : 'pending',
                        'attempts' => $attempts,
                        'last_error' => $exception->getMessage(),
                    ]);
                }
            });

        return self::SUCCESS;
    }
}
