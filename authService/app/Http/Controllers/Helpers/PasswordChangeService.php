<?php

namespace App\Http\Controllers\Helpers;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\HttpException;

class PasswordChangeService
{
    public function changePassword(string $token, string $oldPassword, string $newPassword): void
    {
        $decoded = JWT::decode($token, new Key(config('jwt.secret'), 'HS256'));
        $email = $decoded->email ?? null;

        if (!$email) {
            throw new HttpException(401, 'Invalid token');
        }

        $user = User::where('email', $email)->firstOrFail();

        if (!Hash::check($oldPassword, $user->password)) {
            throw new HttpException(403, 'Wrong password');
        }

        $user->password = Hash::make($newPassword);
        $user->save();
    }
}
