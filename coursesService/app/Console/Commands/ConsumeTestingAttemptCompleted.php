<?php

namespace App\Console\Commands;

use App\Services\TestingAttemptCompletedHandler;
use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class ConsumeTestingAttemptCompleted extends Command
{
    protected $signature = 'rabbitmq:consume-testing-attempt-completed';
    protected $description = 'Consume testing.attempt.completed and update enrollments progress';

    public function __construct(private readonly TestingAttemptCompletedHandler $handler)
    {
        parent::__construct();
    }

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
            $channel->basic_qos(0, 10, false);

            $channel->basic_consume(
                'courses-testing-attempt-completed-queue',
                'courses-testing-attempt-completed-consumer',
                false,
                false,
                false,
                false,
                fn (AMQPMessage $msg) => $this->handler->handle($msg, $this),
            );

            while ($channel->is_consuming()) {
                $channel->wait();
            }

            return self::SUCCESS;
        } catch (Exception $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
