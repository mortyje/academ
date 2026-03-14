<?php

namespace App\Models;

class TestVersion extends BaseModel
{
    protected $table = 'test_versions';

    protected $fillable = [
        'test_id',
        'kind',
        'version',
        'title',
        'description',
        'time_limit_sec',
        'items',
        'settings',
        'themes',
        'tags',
        'max_score',
    ];

    protected $casts = [
        'items' => 'array',
        'settings' => 'array',
        'themes' => 'array',
        'tags' => 'array',
        'max_score' => 'float',
    ];
}
