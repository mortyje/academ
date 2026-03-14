<?php

namespace App\Models;

class AttemptResultItem extends BaseModel
{
    protected $table = 'attempt_result_items';

    protected $fillable = [
        'attempt_id',
        'item_id',
        'weight',
        'selected_option_ids',
        'correct_option_ids',
        'is_correct',
        'score_awarded',
        'max_score',
        'status',
        'answer_text',
        'comment',
    ];

    protected $casts = [
        'selected_option_ids' => 'array',
        'correct_option_ids' => 'array',
        'is_correct' => 'boolean',
        'score_awarded' => 'float',
        'max_score' => 'float',
    ];
}
