<?php

namespace App\Services\Events;

use App\Models\OutboxEvent;

class OutboxService
{
    public function push(string $routingKey, array $payload): OutboxEvent
    {
        return OutboxEvent::create([
            'routing_key' => $routingKey,
            'payload' => $payload,
            'status' => 'pending',
            'created_at' => now(),
            'attempts' => 0,
        ]);
    }
}
