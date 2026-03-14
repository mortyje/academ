<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class CourseContent extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'course_contents';

    protected $fillable = [
        'course_id',
        'group_id',
        'modules',
    ];

    protected $attributes = [
        'course_id' => null,
        'group_id' => null,
        'modules' => [
            [
                'id' => '',
                'title' => '',
                'lessons' => [
                    [
                        'id' => '',
                        'title' => '',
                        'type' => 'video',
                        'video_key' => '',
                        'content' => '',
                        'test_id' => null,
                    ],
                ],
            ],
        ],
    ];
}
