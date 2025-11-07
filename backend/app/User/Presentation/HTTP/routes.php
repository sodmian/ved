<?php

use App\User\Presentation\HTTP\GetRandomAvatarController;
use App\User\Presentation\HTTP\PresetController;
use App\User\Presentation\HTTP\PresetHistoryController;
use App\User\Presentation\HTTP\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('user')->group(function () {
    Route::prefix('preset')->group(function () {
        Route::prefix('history')->group(function () {
            Route::patch('{id}', [PresetHistoryController::class, 'update']);
        });

        Route::get('', [PresetController::class, 'index']);
        Route::get('{id}', [PresetController::class, 'show']);
        Route::post('', [PresetController::class, 'store']);
        Route::patch('{id}', [PresetController::class, 'update']);
        Route::delete('{id}', [PresetController::class, 'destroy']);
    });

    Route::get('/search', [UserController::class, 'search'])->name('user.search');
    Route::get('random-avatar', GetRandomAvatarController::class);
    Route::get('', [UserController::class, 'index']);
    Route::get('{id}', [UserController::class, 'show']);
    Route::post('', [UserController::class, 'store']);
    Route::put('{id}', [UserController::class, 'update']);
    Route::delete('{id}', [UserController::class, 'destroy']);
});
