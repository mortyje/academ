<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Wire\AMQPTable;

class SetupRabbitMQTopologyCommand extends Command
{
    protected $signature = 'rabbitmq:setup-topology';
    protected $description = 'Declare exchange/queue/bindings for testing service';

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

            $exchange = config('rabbitmq.exchange');
            $queue = config('rabbitmq.queue');
            $dlq = config('rabbitmq.dlq');

            $channel->exchange_declare($exchange, 'topic', false, true, false);
            $channel->exchange_declare("{$exchange}.dlq", 'topic', false, true, false);

            $channel->queue_declare($dlq, false, true, false, false);
            $channel->queue_bind($dlq, "{$exchange}.dlq", '#');

            $channel->queue_declare(
                $queue,
                false,
                true,
                false,
                false,
                false,
                new AMQPTable([
                    'x-dead-letter-exchange' => "{$exchange}.dlq",
                ]),
            );

            foreach ([
                'learning.course_structure.updated',
                'auth.user.deleted',
                'courses.enrollment.changed',
                'courses.group.deleted',
            ] as $routingKey) {
                $channel->queue_bind($queue, $exchange, $routingKey);
            }

            // Cleanup from legacy topology where testing queue listened to user-events/user.deleted.
            try {
                $channel->queue_unbind($queue, 'user-events', 'user.deleted');
            } catch (Exception) {
                // ignore: legacy exchange/binding may not exist in this environment
            }

            $channel->close();
            $connection->close();

            $this->info('RabbitMQ topology configured');
            return self::SUCCESS;
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
