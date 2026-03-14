<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use Throwable;

class SetupRabbitMQPublisher extends Command
{
    protected $signature = 'rabbitmq:setup-publisher';
    protected $description = 'Setup RabbitMQ exchange for profile domain events';

    public function handle(): int
    {
        $connection = null;

        try {
            $connection = new AMQPStreamConnection(
                config('rabbitmq.host'),
                config('rabbitmq.port'),
                config('rabbitmq.user'),
                config('rabbitmq.password'),
            );

            $channel = $connection->channel();
            $exchange = (string) config('rabbitmq.domain_exchange');

            $channel->exchange_declare($exchange, 'topic', false, true, false);
            $channel->close();

            $this->info('RabbitMQ publisher setup completed');
            $this->line('Exchange: '.$exchange);

            return self::SUCCESS;
        } catch (Exception $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            try {
                if ($connection !== null && $connection->isConnected()) {
                    $connection->close();
                }
            } catch (Throwable) {
                // no-op
            }
        }
    }
}
