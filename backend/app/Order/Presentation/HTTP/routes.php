<?php

use App\Common\Infrastructure\Laravel\Middleware\DynamicQuery;
use App\Order\Presentation\HTTP\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('order')->group(function () {
    Route::get('', [OrderController::class, 'index'])
        ->middleware(DynamicQuery::class)
        ->name('order.index');

    Route::get('search', [OrderController::class, 'search']);
    Route::get('statuses', [OrderController::class, 'statuses']);
    Route::get('{id}', [OrderController::class, 'show']);
    Route::patch('{id}', [OrderController::class, 'update']);
});
