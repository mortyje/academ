<?php

return [
    'host' => env('RABBITMQ_HOST', 'rabbitmq'),
    'port' => (int) env('RABBITMQ_PORT', 5672),
    'user' => env('RABBITMQ_USER', 'guest'),
    'password' => env('RABBITMQ_PASSWORD', 'guest'),

    'domain_exchange' => env('RABBITMQ_DOMAIN_EXCHANGE', 'academy.domain.events'),
    'domain_routing_key' => env('RABBITMQ_DOMAIN_ROUTING_KEY', 'learning.course_structure.updated'),
];
