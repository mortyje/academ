<?php

namespace App\Console\Commands;

use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Exception\AMQPConnectionClosedException;
use Throwable;

class SetupRabbitMQPublisher extends Command
{
    protected $signature = 'rabbitmq:setup-publisher';
    protected $description = 'Setup RabbitMQ exchanges for learning events';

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

            $domainExchange = config('rabbitmq.domain_exchange');

            $channel->exchange_declare($domainExchange, 'topic', false, true, false);

            $channel->close();

            $this->info('RabbitMQ exchange declared successfully');
            $this->line("Domain exchange: {$domainExchange}");

            return self::SUCCESS;
        } catch (AMQPConnectionClosedException $e) {
            $this->error('RabbitMQ connection closed: '.$e->getMessage());
            return self::FAILURE;
        } catch (Exception $e) {
            $this->error('RabbitMQ setup failed: '.$e->getMessage());
            return self::FAILURE;
        } finally {
            try {
                if ($connection !== null && $connection->isConnected()) {
                    $connection->close();
                }
            } catch (Throwable $e) {
                $this->warn('Error closing RabbitMQ connection: '.$e->getMessage());
            }
        }
    }
}
