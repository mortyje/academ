<?php

use App\Http\Controllers\LearningController;
use App\Http\Controllers\VideoUploadController;
use Illuminate\Support\Facades\Route;

Route::prefix('learning')->middleware(['jwt.verify'])->group(function () {

    Route::get('/groups/{groupId}/structure', [LearningController::class, 'groupStructure']);
    Route::get('/groups/{groupId}/lessons/{lessonId}', [LearningController::class, 'groupLesson']);

    Route::middleware(['role:teacher,admin'])->group(function () {
        Route::post('/groups/{groupId}/modules', [LearningController::class, 'groupCreateModule']);

        Route::patch('/groups/{groupId}/modules/{moduleId}', [LearningController::class, 'groupUpdateModule']);
        Route::delete('/groups/{groupId}/modules/{moduleId}', [LearningController::class, 'groupDeleteModule']);

        Route::post('/groups/{groupId}/modules/{moduleId}/lessons', [LearningController::class, 'groupCreateLesson']);
        Route::patch('/groups/{groupId}/modules/{moduleId}/lessons/{lessonId}', [LearningController::class, 'groupUpdateLesson']);
        Route::delete('/groups/{groupId}/modules/{moduleId}/lessons/{lessonId}', [LearningController::class, 'groupDeleteLesson']);

        Route::post('videos/upload', [VideoUploadController::class, 'upload']);
    });

});
