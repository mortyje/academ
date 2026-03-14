<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Helpers\TokenService;
use App\Jobs\Mails\ResendVerificationEmail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;

class VerificationController extends Controller
{
    public function verify(Request $request): JsonResponse|RedirectResponse
    {
        $user = User::findOrFail($request->route('id'));

        $status = 'success';
        $message = 'Email has been verified!';

        if (! hash_equals((string) $request->route('hash'), sha1($user->getEmailForVerification()))) {
            $status = 'error';
            $message = 'Invalid verification link';
        }

        if ($user->hasVerifiedEmail()) {
            $status = 'error';
            $message = 'Email already verified.';
        }

        $user->markEmailAsVerified();

        $userAgent = $request->header('User-Agent') ?? 'unknown';
        $userAgentHash = md5($userAgent);

        $redisKey = $user->email . ':' . $userAgentHash;
        $existingToken = Redis::get($redisKey);

        if ($existingToken) {
            $token = TokenService::issueToken($user, $userAgentHash);

            return response()->json([
                'message' => 'Email has been verified!'
            ])->cookie(
                'jwt_token',
                $token,
                config('jwt.TTL') / 60,
                '/',
                null,
                true,
                true,
                false,
                'Strict'
            );
        } elseif (Redis::exists('blacklist:' . $redisKey)) {
            $status = 'error';
            $message = 'Token is blacklisted.';
        }

        $data = [
            'status'  => $status,
            'message' => $message,
        ];

        $redirectUrl = config('mail.frontendUrl') . 'verification-result' . '?' . http_build_query($data);

        return redirect()->away($redirectUrl);
    }


    public function notice(): JsonResponse
    {
        return response()->json(['message' => 'You need to confirm your email address.']);
    }

    public function resendVerify(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->input('email'))->first();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email already verified'], 400);
        }

        ResendVerificationEmail::dispatch($user);

        return response()->json(['message' => 'Verification link sent!']);
    }
}
