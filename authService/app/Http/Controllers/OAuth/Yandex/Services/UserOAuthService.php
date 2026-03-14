<?php

namespace App\Http\Controllers\OAuth\Yandex\Services;

use App\Models\User;
use Illuminate\Support\Str;

class UserOAuthService
{
    public function findOrCreateUser(array $userData): User
    {
        return User::firstOrCreate(
            ['email' => $userData['default_email']],
            [
                'name' => $userData['display_name'],
                'email' => $userData['default_email'],
                'email_verified_at' => now(),
                'password' => bcrypt(Str::password()),
            ]
        );
    }
}
