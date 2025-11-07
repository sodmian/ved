<?php

use App\Supply\Presentation\HTTP\SupplyController;
use Illuminate\Support\Facades\Route;

Route::prefix('supply')
    ->group(function () {
        Route::get('{id}', [SupplyController::class, 'show']);

        Route::prefix('transport-container-info')->group(function () {
            Route::get('{num}', [SupplyController::class, 'showTransportContainerInfoByNum']);
        });
    });
