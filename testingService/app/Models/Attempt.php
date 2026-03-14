<?php

namespace App\Models;

class Attempt extends BaseModel
{
    protected $table = 'attempts';

    protected $fillable = [
        'user_id',
        'lesson_id',
        'group_id',
        'test_id',
        'test_version_id',
        'version',
        'context_key',
        'status',
        'started_at',
        'expires_at',
        'submitted_at',
        'score_auto',
        'score_total',
        'max_score',
        'needs_review_count',
        'snapshot_items',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'submitted_at' => 'datetime',
        'snapshot_items' => 'array',
        'score_auto' => 'float',
        'score_total' => 'float',
        'max_score' => 'float',
    ];
}
