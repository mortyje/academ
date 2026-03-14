<?php

return [
    'host' => env('RABBITMQ_HOST', 'rabbitmq'),
    'port' => (int) env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER', 'guest'),
    'password' => env('RABBITMQ_PASSWORD', 'guest'),
    'domain_exchange' => env('RABBITMQ_DOMAIN_EXCHANGE', 'academy.domain.events'),
    'user_deleted_routing_key' => env('RABBITMQ_USER_DELETED_ROUTING_KEY', 'auth.user.deleted'),
    'user_deletion_queue' => env('RABBITMQ_USER_DELETION_QUEUE', 'courses.user-deletion-events-queue'),
    'user_deletion_consumer_tag' => env('RABBITMQ_USER_DELETION_CONSUMER_TAG', 'courses-user-deletion-consumer'),
];
