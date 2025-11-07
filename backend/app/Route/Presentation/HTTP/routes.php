<?php

use App\Route\Presentation\HTTP\CarrierController;
use App\Route\Presentation\HTTP\RouteController;
use Illuminate\Support\Facades\Route;

Route::prefix('route')->group(function () {
    Route::get('carrier/list', [CarrierController::class, 'list']);
    Route::get('statuses', [RouteController::class, 'statuses']);
    Route::get('types', [RouteController::class, 'types']);
});
