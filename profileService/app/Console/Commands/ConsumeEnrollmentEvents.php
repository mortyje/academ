<?php

namespace App\Console\Commands;

use App\Services\EnrollmentEventHandler;
use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

class ConsumeEnrollmentEvents extends Command
{
    protected $signature = 'rabbitmq:consume-enrollment-events';
    protected $description = 'Consume enrollment events from Courses Service and update profiles';

    public function __construct(
        private readonly EnrollmentEventHandler $handler,
    )
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('🐰 Starting enrollment consumer (Profile Service)...');
        $this->info('');

        $connection = null;

        try {
            $this->info('Connecting to RabbitMQ...');
            $connection = new AMQPStreamConnection(
                config('rabbitmq.host'),
                config('rabbitmq.port'),
                config('rabbitmq.user'),
                config('rabbitmq.password')
            );
            $this->line('  ✓ Connected');
            $this->info('');

            $channel = $connection->channel();

            $this->info('Connecting to queue...');
            $channel->queue_declare(
                'profile-enrollment-queue',
                true,
                true,
                false,
                false
            );
            $this->line('  ✓ Connected to queue profile-enrollment-queue');
            $this->info('');

            $channel->basic_qos(0, 1, false);

            $this->info('✓ Waiting for events...');
            $this->info('Press CTRL+C to stop');
            $this->info('');

            $channel->basic_consume(
                'profile-enrollment-queue',
                'enrollment-consumer',
                false,
                false,
                false,
                false,
                function (AMQPMessage $msg) {
                    $this->handler->handle($msg, $this);
                }
            );

            while ($channel->is_consuming()) {
                try {
                    $channel->wait();
                } catch (Exception $e) {
                    $this->error('Channel error: ' . $e->getMessage());
                    break;
                }
            }

            return self::SUCCESS;

        } catch (Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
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
