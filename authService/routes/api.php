<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OAuth\Yandex\AuthYandexController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/email/verify', [VerificationController::class, 'notice'])
    ->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->middleware('signed')
    ->name('verification.verify');

Route::post('/email/verification-notification', [VerificationController::class, 'resendVerify'])
    ->middleware('throttle:6,1')
    ->name('verification.send');

Route::prefix('auth')->group(function () {
    Route::post('register', [RegisterController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-forgot-password', [AuthController::class, 'resetForgotPassword']);

    Route::post('yandex', [AuthYandexController::class, 'login']);

    Route::get('revoke', [AuthController::class, 'revoke']);

    Route::middleware(['jwt.verify'])->group(function () {

        Route::middleware(['jwt.email.verified'])->group(function () {
            Route::get('me', [AuthController::class, 'me']);
        });

        Route::post('change-password', [AuthController::class, 'changePassword']);

        Route::post('logout', [AuthController::class, 'logout']);
    });
});

