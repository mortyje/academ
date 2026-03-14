<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

class CourseEnrollment extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'course_enrollments';
    protected $primaryKey = '_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $appends = ['id'];

    protected $fillable = [
        'student_id',
        'course_id',
        'group_id',
        'enrollment_date',
        'status',
        'progress',
        'completed_at',
        'payment_id',
    ];

    protected $attributes = [
        'progress' => 0,
        'status' => 'active',
    ];
}
