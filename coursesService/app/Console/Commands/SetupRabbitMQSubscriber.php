<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Wire\AMQPTable;
use Throwable;

class SetupRabbitMQSubscriber extends Command
{
    protected $signature = 'rabbitmq:setup-subscriber';
    protected $description = 'Setup RabbitMQ queue and binding for auth.user.deleted (Courses Service)';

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

            $queue = (string) config('rabbitmq.user_deletion_queue');
            $exchange = (string) config('rabbitmq.domain_exchange');
            $routingKey = (string) config('rabbitmq.user_deleted_routing_key');

            $channel->exchange_declare($exchange, 'topic', false, true, false);

            $channel->queue_declare(
                $queue,
                false,
                true,
                false,
                false,
                false,
                new AMQPTable([
                    'x-message-ttl' => 86400000,
                    'x-max-length' => 100000,
                ]),
            );

            $channel->queue_bind($queue, $exchange, $routingKey);

            // Cleanup of legacy topology from user-events/user.deleted flow.
            try {
                $channel->queue_unbind('user-deletion-events-queue', 'user-events', 'user.deleted');
            } catch (Exception) {
                // ignore: legacy binding may already be absent
            }

            $channel->close();

            $this->info('RabbitMQ subscriber setup completed');
            $this->line('Queue: '.$queue);
            $this->line('Exchange: '.$exchange);
            $this->line('Routing key: '.$routingKey);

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
