<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class CourseLessonProjection extends BaseModel
{
    protected $table = 'course_lessons_projection';

    protected $primaryKey = 'lesson_id';

    public $timestamps = false;

    protected $fillable = [
        'lesson_id',
        'course_id',
        'group_id',
        'test_id',
        'type',
        'is_active',
        'updated_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'updated_at' => 'datetime',
    ];

    public function scopeByCourse(Builder $query, string $courseId): Builder
    {
        return $query->where('course_id', $courseId);
    }
}
