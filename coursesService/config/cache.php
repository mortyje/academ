<?php

use Illuminate\Support\Str;

return [

    'default' => env('CACHE_STORE', 'redis'),

    'stores' => [

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_CACHE_CONNECTION', 'cache'),
            'lock_connection' => env('REDIS_CACHE_LOCK_CONNECTION', 'cache'),
        ],

    ],

    'prefix' => env('CACHE_PREFIX', ''),

    'ttl' => [
        'course' => env('CACHE_TTL_COURSE', 3600),
        'course_list' => env('CACHE_TTL_COURSE_LIST', 3600),
        'group' => env('CACHE_TTL_GROUP', 1800),
        'group_list' => env('CACHE_TTL_GROUP_LIST', 1800),
        'enrollment' => env('CACHE_TTL_ENROLLMENT', 1800),
        'enrollment_list' => env('CACHE_TTL_ENROLLMENT_LIST', 1800),
    ],

    'keys' => [
        'course' => 'course:',
        'course_list' => 'courses:list:',
        'group' => 'group:',
        'group_list' => 'groups:list:',
        'enrollment' => 'enrollment:',
        'enrollment_list' => 'enrollments:list:',
    ],

    'tags' => [
        'courses_list' => 'courses_list',
        'groups_list' => 'groups_list',
        'enrollments_list' => 'enrollments_list',
    ],


];
