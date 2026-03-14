<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;

class SetupTestingAttemptCompletedSubscriber extends Command
{
    protected $signature = 'rabbitmq:setup-testing-attempt-completed-subscriber';
    protected $description = 'Setup queue for testing attempt completed events';

    public function handle(): int
    {
        try {
            $connection = new AMQPStreamConnection(
                config('rabbitmq.host'),
                config('rabbitmq.port'),
                config('rabbitmq.user'),
                config('rabbitmq.password'),
            );
            $channel = $connection->channel();

            $channel->exchange_declare('academy.domain.events', 'topic', false, true, false);
            $channel->queue_declare('profile-testing-attempt-completed-queue', false, true, false, false);
            $channel->queue_bind('profile-testing-attempt-completed-queue', 'academy.domain.events', 'testing.attempt.completed');

            $channel->close();
            $connection->close();

            return self::SUCCESS;
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
