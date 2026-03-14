<?php

namespace App\Models;

class AttemptAnswer extends BaseModel
{
    protected $table = 'attempt_answers';

    protected $fillable = [
        'attempt_id',
        'answers',
    ];

    protected $casts = [
        'answers' => 'array',
    ];
}
