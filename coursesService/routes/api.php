<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\CourseEnrollmentController;

Route::prefix('courses')->middleware(['jwt.verify'])->group(function () {

    Route::get('', [CourseController::class, 'index']);
    Route::get('/{courseId}', [CourseController::class, 'show']);

    Route::middleware(['role:admin'])->group(function () {
        Route::post('', [CourseController::class, 'store']);
        Route::patch('/{courseId}', [CourseController::class, 'update']);
        Route::delete('/{courseId}', [CourseController::class, 'destroy']);
    });
});

Route::prefix('groups')->middleware(['jwt.verify'])->group(function () {

    Route::get('', [GroupController::class, 'index']);
    Route::get('/{groupId}', [GroupController::class, 'show']);

    Route::middleware(['role:admin'])->group(function () {
        Route::post('', [GroupController::class, 'store']);
        Route::delete('/{groupId}', [GroupController::class, 'destroy']);
    });

    Route::middleware(['role:teacher,admin', 'group.ownership'])->group(function () {
        Route::patch('/{groupId}', [GroupController::class, 'update']);
    });
});

Route::prefix('enrollments')->group(function () {

    Route::middleware(['jwt.verify', 'role:student', 'student.ownership'])->group(function () {

        Route::get('/', [CourseEnrollmentController::class, 'index']);

        Route::get('/{id}', [CourseEnrollmentController::class, 'show']);

        Route::post('/reserve', [CourseEnrollmentController::class, 'reserve'])
            ->middleware('throttle:3,1');

        Route::patch('/confirm/{reservationId}', [CourseEnrollmentController::class, 'confirm']);

        Route::patch('/{id}', [CourseEnrollmentController::class, 'update']);
    });

    Route::middleware(['jwt.verify', 'role:admin'])->group(function () {
        Route::post('/', [CourseEnrollmentController::class, 'store']);

        Route::delete('/{id}', [CourseEnrollmentController::class, 'destroy']);
    });
});
