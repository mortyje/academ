<?php

namespace App\Models;

class IdempotencyKey extends BaseModel
{
    protected $table = 'idempotency_keys';

    protected $fillable = [
        'scope',
        'idempotency_key',
        'request_hash',
        'response',
        'status_code',
    ];

    protected $casts = [
        'response' => 'array',
    ];
}
