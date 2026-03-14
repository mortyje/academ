<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

class Profile extends Model
{
    use HasFactory;

    protected $connection = 'mongodb';
    protected $collection = 'profiles';

    protected $fillable = [
      'user_id',
      'personal_info',
      'education_info',
      'settings',
      'cached_stats'
    ];

    protected $attributes = [
        'personal_info' => [
            'display_name' => '',
            'avatar_url' => '',
            'bio' => '',
            'city' => '',
            'telegram' => ''
        ],
        'education_info' => [
            'exam_goals' => [],
            'groups' => []
        ],
        'settings' => [
            'timezone' => 'Europe/Moscow',
            'notifications' => [
                'email_enabled' => true,
                'push_enabled' => true,
                'digest_frequency' => 'daily',
                'channels' => [
                    'assignment_deadline' => true,
                    'test_available' => true,
                    'grade_posted' => true,
                    'system_announcement' => false,
                ]
            ]
        ],
        'cached_stats' => [
            'total_learning_hours' => 0,
            'average_grade' => 0,
            'points_balance' => 0,
            'achievements_count' => 0
        ]
    ];

    public static function findByUserId($userId): Profile|null
    {
        return self::where('user_id', $userId)->first();
    }

    public static function findOrCreateByUserId($userId): Profile
    {
        return self::firstOrCreate(
            ['user_id' => $userId],
            ['user_id' => $userId]
        );
    }
}
