<?php

use App\Http\Middleware\JwtVerify;
use App\Http\Middleware\RoleCheck;
use App\Http\Middleware\VerifyGroupOwnership;
use App\Http\Middleware\VerifyStudentOwnership;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'jwt.verify' => JwtVerify::class,
            'role' => RoleCheck::class,
            'group.ownership' => VerifyGroupOwnership::class,
            'student.ownership' => VerifyStudentOwnership::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
