<?php

namespace App\Services;

use App\Models\User;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Message\AMQPMessage;

class UserDeletionEventHandler
{
    public function handle(AMQPMessage $message, ?Command $command = null): void
    {
        try {
            $payload = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
            $userId = (string) ($payload['user_id'] ?? '');

            if ($userId === '') {
                $command?->warn('Skip message without user_id');
                $message->ack();

                return;
            }

            $command?->info('Processing user deletion: '.$userId);

            User::query()->where('id', $userId)->forceDelete();

            Log::info('User deleted from Auth', ['user_id' => $userId]);

            $message->ack();
        } catch (Exception $exception) {
            Log::error('Failed to delete user', ['error' => $exception->getMessage()]);
            $message->nack(true);
        }
    }
}
