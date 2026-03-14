<?php

namespace App\Models;

class UserCourseRestriction extends BaseModel
{
    protected $table = 'user_course_restrictions';

    protected $fillable = [
        'user_id',
        'course_id',
        'can_start_attempts',
        'reason',
        'updated_at',
    ];

    protected $casts = [
        'can_start_attempts' => 'boolean',
        'updated_at' => 'datetime',
    ];
}
