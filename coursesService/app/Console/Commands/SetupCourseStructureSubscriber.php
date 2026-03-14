<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Wire\AMQPTable;
use Throwable;

class SetupCourseStructureSubscriber extends Command
{
    protected $signature = 'rabbitmq:setup-course-structure-subscriber';
    protected $description = 'Setup RabbitMQ queue and binding for learning.course_structure.updated (Courses Service)';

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
            $exchange = 'academy.domain.events';
            $routingKey = 'learning.course_structure.updated';
            $queue = 'course-structure-updates-queue';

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
            $channel->close();

            $this->info('Course structure subscriber configured');
            $this->line('Queue: '.$queue);
            $this->line('Exchange: '.$exchange);
            $this->line('Routing key: '.$routingKey);

            return self::SUCCESS;
        } catch (Exception $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            try {
                if ($connection !== null && $connection->isConnected()) {
                    $connection->close();
                }
            } catch (Throwable $e) {
                $this->warn('Warning closing RabbitMQ connection: '.$e->getMessage());
            }
        }
    }
}
