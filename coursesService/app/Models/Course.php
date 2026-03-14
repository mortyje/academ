<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'courses';
    protected $primaryKey = '_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $appends = ['id'];

    protected $fillable = [
        'subject',
        'exam_type',
        'title',
        'description',
        'group_ids',
        'duration_weeks',
        'modules'
    ];
}
