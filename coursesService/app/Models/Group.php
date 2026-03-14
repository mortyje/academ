<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

class Group extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'groups';
    protected $primaryKey = '_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $appends = ['id'];

    protected $fillable = [
        'course_id',
        'name',
        'start_date',
        'end_date',
        'max_students',
        'current_students',
        'schedule',
        'teacher_id',
        'status',
    ];

    protected $attributes = [
        'current_students' => 0,
        'status' => 'planned',
    ];
}
