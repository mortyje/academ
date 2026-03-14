<?php

namespace App\Http\Controllers\Helpers;

use App\Jobs\Mails\SendPasswordResetEmail;
use App\Mail\ResetForgotPasswordMail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

class PasswordResetService
{
    public function sendResetLink(string $email): bool
    {
        $token = Str::random(64);
        Redis::setex('reset_password_token:' . $token, 3600, $email);

        SendPasswordResetEmail::dispatch($email, $token);

        return true;
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        $email = Redis::get('reset_password_token:' . $token);

        if (!$email) {
            return false;
        }

        $user = User::where('email', $email)->firstOrFail();
        $user->password = Hash::make($newPassword);
        $user->save();

        Redis::del('reset_password_token:' . $token);

        return true;
    }
}
