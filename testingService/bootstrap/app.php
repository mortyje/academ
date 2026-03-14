<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\AttemptOwnership;
use App\Http\Middleware\JwtVerify;
use App\Http\Middleware\ReviewOwnership;
use App\Http\Middleware\RoleCheck;
use Illuminate\Http\Middleware\HandleCors;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([HandleCors::class]);
        $middleware->alias([
            'jwt.verify' => JwtVerify::class,
            'role' => RoleCheck::class,
            'attempt.ownership' => AttemptOwnership::class,
            'review.ownership' => ReviewOwnership::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
