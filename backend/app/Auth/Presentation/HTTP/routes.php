<?php

use App\Auth\Presentation\HTTP\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')
    ->group(function () {
        Route::post('login', [AuthController::class, 'login'])
            ->name('auth.login');

        Route::post('logout', [AuthController::class, 'logout'])
            ->name('auth.logout');

        Route::post('refresh', [AuthController::class, 'refresh'])
            ->name('auth.refresh');

        Route::get('me', [AuthController::class, 'me'])
            ->name('auth.me');
    });
