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
    protected $description = 'Setup RabbitMQ exchange for course events';

    public function handle(): int
    {
        $this->info('🐰 Setting up RabbitMQ Publisher...');
        $this->info('');

        $connection = null;

        try {
            // Подключаемся к RabbitMQ
            $this->info('Connecting to RabbitMQ...');
            $connection = new AMQPStreamConnection(
                config('rabbitmq.host'),
                config('rabbitmq.port'),
                config('rabbitmq.user'),
                config('rabbitmq.password'),
            );
            $this->line('  ✓ Connected to RabbitMQ');

            // Получаем канал
            $this->info('Opening channel...');
            $channel = $connection->channel();
            $this->line('  ✓ Channel opened');
            $this->info('');

            // Объявляем exchange
            $this->info('Declaring exchange...');
            $this->line('  Name: course-events');
            $this->line('  Type: topic');
            $this->line('  Durable: Yes');

            $channel->exchange_declare(
                'course-events',
                'topic',
                false,
                true,
                false,
            );

            $this->line('  ✓ Exchange declared successfully');
            $this->info('');

            $channel->close();

            $this->info('✅ Publisher setup completed successfully!');
            $this->info('');

            return self::SUCCESS;

        } catch (AMQPConnectionClosedException $e) {
            $this->error('❌ Connection to RabbitMQ failed (connection closed)');
            $this->error('Error: ' . $e->getMessage());
            $this->error('');
            return self::FAILURE;

        } catch (Exception $e) {
            $this->error('❌ Unexpected error: ' . $e->getMessage());
            $this->error('');
            $this->error('Trace:');
            $this->line($e->getTraceAsString());
            return self::FAILURE;

        } finally {
            try {
                if ($connection !== null && $connection->isConnected()) {
                    $connection->close();
                    $this->line('Connection closed');
                }
            } catch (Throwable $e) {
                $this->warn('⚠️ Warning: ' . $e->getMessage());
            }
        }
    }
}
