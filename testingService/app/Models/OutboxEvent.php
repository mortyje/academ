<?php

namespace App\Models;

class OutboxEvent extends BaseModel
{
    protected $table = 'outbox_events';

    public $timestamps = false;

    protected $fillable = [
        'routing_key',
        'payload',
        'status',
        'created_at',
        'sent_at',
        'attempts',
        'last_error',
    ];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
        'sent_at' => 'datetime',
    ];
}
