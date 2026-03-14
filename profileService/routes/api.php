<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('profile')->group(function () {

    Route::middleware('validate.token')->group(function () {
        Route::get('', [ProfileController::class, 'getProfile']);
        Route::get('settings', [ProfileController::class, 'getSettings']);
        Route::get('groups', [ProfileController::class, 'getGroups']);
        Route::get('exam-goals', [ProfileController::class, 'getExamGoals']);
        Route::patch('settings', [ProfileController::class, 'updateSettings']);
        Route::patch('personal-info', [ProfileController::class, 'updatePersonalInfo']);
        Route::patch('education-info', [ProfileController::class, 'updateEducationInfo']);
        Route::patch('cached-stats', [ProfileController::class, 'updateCachedStats']);
        Route::delete('', [ProfileController::class, 'deleteProfile']);
    });

    Route::get('{user_id}', [ProfileController::class, 'getProfileByUserId']);

});
