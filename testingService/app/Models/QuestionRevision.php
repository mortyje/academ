<?php

namespace App\Models;

class QuestionRevision extends BaseModel
{
    protected $table = 'question_revisions';

    protected $fillable = [
        'question_id',
        'kind',
        'revision',
        'prompt',
        'type',
        'theme',
        'tags',
        'options',
        'correct_indices',
        'explanation',
    ];

    protected $casts = [
        'tags' => 'array',
        'options' => 'array',
        'correct_indices' => 'array',
    ];
}
