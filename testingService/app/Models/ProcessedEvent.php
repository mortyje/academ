<?php

namespace App\Models;

class ProcessedEvent extends BaseModel
{
    protected $table = 'processed_events';

    protected $primaryKey = 'event_id';

    public $timestamps = false;

    protected $fillable = [
        'event_id',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];
}
