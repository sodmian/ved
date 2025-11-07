<?php

use App\Common\Infrastructure\Laravel\Middleware\DynamicQuery;
use App\Insurance\Presentation\HTTP\InsuranceController;
use Illuminate\Support\Facades\Route;

Route::prefix('insurance')->group(function () {
    Route::get('', [InsuranceController::class, 'index'])
        ->middleware(DynamicQuery::class)
        ->name('insurance.index');
    Route::get('statuses', [InsuranceController::class, 'statuses']);
    Route::get('{id}', [InsuranceController::class, 'show']);
    Route::patch('{id}', [InsuranceController::class, 'update']);
});
