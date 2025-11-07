<?php

use App\CarPickup\Presentation\HTTP\CarPickupController;
use App\CarPickup\Presentation\HTTP\RailwayTrackingController;
use App\Common\Infrastructure\Laravel\Middleware\DynamicQuery;
use Illuminate\Support\Facades\Route;

Route::prefix('car-pickup')->group(function () {
    Route::prefix('railway-tracking')->group(function () {
        Route::get('', [RailwayTrackingController::class, 'index'])->middleware(DynamicQuery::class);
        Route::patch('{id}', [RailwayTrackingController::class, 'update']);
    });

    Route::get('', [CarPickupController::class, 'index'])->middleware(DynamicQuery::class);
    Route::get('{id}', [CarPickupController::class, 'show']);
    Route::patch('{id}', [CarPickupController::class, 'update']);
});
