<?php

namespace App\Console\Commands;

use App\Services\UserDeletionEventHandler;
use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

class ConsumeUserDeletionEvents extends Command
{
    protected $signature = 'rabbitmq:consume-user-deletion';
    protected $description = 'Consume auth.user.deleted events and delete users from Courses DB';

    public function __construct(
        private readonly UserDeletionEventHandler $handler,
    ) {
        parent::__construct();
    }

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
            $consumerTag = (string) config('rabbitmq.user_deletion_consumer_tag');

            // passive=true: fail fast if queue was not created by setup command
            $channel->queue_declare($queue, true, true, false, false);
            $channel->basic_qos(0, 1, false);

            $this->info('Waiting for events from queue: '.$queue);

            $channel->basic_consume(
                $queue,
                $consumerTag,
                false,
                false,
                false,
                false,
                function (AMQPMessage $message): void {
                    $this->handler->handle($message, $this);
                },
            );

            while ($channel->is_consuming()) {
                $channel->wait();
            }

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
