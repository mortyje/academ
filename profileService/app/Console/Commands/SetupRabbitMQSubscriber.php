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
    protected $description = 'Setup RabbitMQ queue and binding to exchange (Profile Service)';

    public function handle(): int
    {
        $this->info('🐰 Setting up RabbitMQ Subscriber (Profile Service)...');
        $this->info('');

        $connection = null;

        try {
            $this->info('Connecting to RabbitMQ...');
            $connection = new AMQPStreamConnection(
                config('rabbitmq.host'),
                config('rabbitmq.port'),
                config('rabbitmq.user'),
                config('rabbitmq.password'),
            );
            $this->line('  ✓ Connected');
            $this->info('');

            $channel = $connection->channel();

            $this->info('Step 1: Creating queue...');
            $this->line('  Queue name: profile-enrollment-queue');
            $this->line('  Durable: Yes');

            $channel->queue_declare(
                'profile-enrollment-queue',
                false,
                true,
                false,
                false,
                false,
                new AMQPTable([
                    'x-message-ttl' => 86400000,
                    'x-max-length' => 100000,
                ])
            );
            $this->line('  ✓ Queue created');
            $this->info('');

            $this->info('Step 2: Binding queue to exchange...');
            $this->line('  Exchange: course-events');
            $this->line('  Queue: profile-enrollment-queue');
            $this->line('  Routing keys: enrollment.created, enrollment.cancelled, enrollment.completed');

            $channel->queue_bind(
                'profile-enrollment-queue',
                'course-events',
                'enrollment.created'
            );
            $this->line('  ✓ Binding: enrollment.created');

            $channel->queue_bind(
                'profile-enrollment-queue',
                'course-events',
                'enrollment.cancelled'
            );
            $this->line('  ✓ Binding: enrollment.cancelled');

            $channel->queue_bind(
                'profile-enrollment-queue',
                'course-events',
                'enrollment.completed'
            );
            $this->line('  ✓ Binding: enrollment.completed');

            $this->info('');
            $this->line('  ✓ All bindings established');
            $this->info('');

            $channel->close();

            $this->info('✅ Subscriber setup completed successfully!');
            $this->info('');

            return self::SUCCESS;

        } catch (Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
            $this->error('');
            return self::FAILURE;

        } finally {
            try {
                if ($connection !== null && $connection->isConnected()) {
                    $connection->close();
                }
            } catch (Throwable $e) {
                $this->warn('⚠️ Warning closing connection: ' . $e->getMessage());
            }
        }
    }
}
