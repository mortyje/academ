<?php

namespace App\Models;

class ReviewTask extends BaseModel
{
    protected $table = 'review_tasks';

    protected $fillable = [
        'attempt_id',
        'item_id',
        'group_id',
        'status',
        'claimed_by',
        'graded_at',
    ];

    protected $casts = [
        'graded_at' => 'datetime',
    ];
}
