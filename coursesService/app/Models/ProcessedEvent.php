<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class ProcessedEvent extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'processed_events';

    protected $fillable = [
        'event_id',
        'processed_at',
    ];
}
