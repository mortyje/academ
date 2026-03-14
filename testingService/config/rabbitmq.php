<?php

return [
    'host' => env('RABBITMQ_HOST', 'rabbitmq'),
    'port' => (int) env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER', 'guest'),
    'password' => env('RABBITMQ_PASSWORD', 'guest'),
    'exchange' => env('RABBITMQ_EXCHANGE', 'academy.domain.events'),
    'queue' => env('RABBITMQ_TESTING_QUEUE', 'testing.service.queue'),
    'dlq' => env('RABBITMQ_TESTING_DLQ', 'testing.service.queue.dlq'),
    'consumer_tag' => env('RABBITMQ_TESTING_CONSUMER_TAG', 'testing-service-consumer'),
    'prefetch' => (int) env('RABBITMQ_PREFETCH', 10),
    'retry_limit' => (int) env('RABBITMQ_RETRY_LIMIT', 3),
    'retry_delay_ms' => (int) env('RABBITMQ_RETRY_DELAY_MS', 10000),
];
