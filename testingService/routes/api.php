<?php

use App\Http\Controllers\AttemptController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['jwt.verify'])->group(function () {
    Route::prefix('questions')->middleware('role:teacher,admin')->group(function () {
        Route::get('', [QuestionController::class, 'index']);
        Route::get('/{qId}', [QuestionController::class, 'show']);
        Route::post('', [QuestionController::class, 'store']);
        Route::patch('/{qId}/draft', [QuestionController::class, 'updateDraft']);
        Route::post('/{qId}/publish', [QuestionController::class, 'publish']);
        Route::delete('/{qId}', [QuestionController::class, 'destroy']);
    });

    Route::prefix('tests')->group(function () {
        Route::get('/{tId}/summary', [TestController::class, 'studentSummary'])->middleware('role:student');

        Route::middleware('role:teacher,admin')->group(function () {
            Route::get('', [TestController::class, 'index']);
            Route::get('/{tId}', [TestController::class, 'show']);
            Route::post('', [TestController::class, 'store']);
            Route::patch('/{tId}/draft', [TestController::class, 'updateDraft']);
            Route::post('/{tId}/publish', [TestController::class, 'publish']);
            Route::delete('/{tId}', [TestController::class, 'destroy']);
        });
    });

    Route::prefix('attempts')->group(function () {
        Route::get('', [AttemptController::class, 'index']);
        Route::post('/start', [AttemptController::class, 'start'])->middleware('role:student');
        Route::get('/{aId}', [AttemptController::class, 'show'])->middleware('attempt.ownership');
        Route::put('/{aId}/answers', [AttemptController::class, 'putAnswers'])->middleware([
            'role:student',
            'attempt.ownership',
        ]);
        Route::post('/{aId}/submit', [AttemptController::class, 'submit'])->middleware([
            'role:student',
            'attempt.ownership',
        ]);
        Route::get('/{aId}/result', [AttemptController::class, 'result'])->middleware('attempt.ownership');
    });

    Route::prefix('reviews')->group(function () {
        Route::get('/queue', [ReviewController::class, 'queue'])->middleware('role:teacher,admin');
    });

    Route::prefix('review-tasks')->middleware('role:teacher,admin')->group(function () {
        Route::post('/{rId}/claim', [ReviewController::class, 'claim'])->middleware('review.ownership');
        Route::post('/{rId}/release', [ReviewController::class, 'release'])->middleware('review.ownership');
        Route::post('/{rId}/grade', [ReviewController::class, 'grade'])->middleware('review.ownership');
    });
});
