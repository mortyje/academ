<?php

namespace App\Http\Controllers\Helpers;

use App\Jobs\Mails\SendLoginNotificationEmail;
use App\Models\User;
use Illuminate\Support\Facades\Redis;

final class AuthService
{
    public function isNewDevice(User $user, string $userAgent): bool
    {
        return !Redis::exists($user->email . ':' . $userAgent);
    }

    public function sendLoginMail(User $user, string $userAgent, string $token): void
    {
        SendLoginNotificationEmail::dispatch($user, $userAgent, $token);
    }
}
