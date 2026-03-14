<?php

namespace App\Console\Commands;

use App\Services\Events\EventConsumer;
use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class ConsumeDomainEventsCommand extends Command
{
    protected $signature = 'rabbitmq:consume-domain-events';
    protected $description = 'Consume domain events for testing service';

    public function __construct(
        private readonly EventConsumer $consumer,
    ) {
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
            $channel->basic_qos(0, config('rabbitmq.prefetch'), false);

            $channel->basic_consume(
                config('rabbitmq.queue'),
                config('rabbitmq.consumer_tag'),
                false,
                false,
                false,
                false,
                fn (AMQPMessage $message) => $this->consumer->consume($message, $this),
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
