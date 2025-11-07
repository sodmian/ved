<?php

use App\Common\Infrastructure\Laravel\Middleware\DynamicQuery;
use App\Customs\Presentation\HTTP\CustomsController;
use App\Customs\Presentation\HTTP\DeclarantController;
use App\Customs\Presentation\HTTP\DeclarationController;
use Illuminate\Support\Facades\Route;

Route::prefix('customs')->group(function () {
    Route::prefix('clearance')->group(function () {
        Route::get('', [CustomsController::class, 'index'])
            ->middleware(DynamicQuery::class)
            ->name('customs.index');
        Route::get('{id}', [CustomsController::class, 'show']);
    });

    Route::get('declarant/list', [DeclarantController::class, 'list']);
    Route::get('declarant/types', [DeclarantController::class, 'types']);
    Route::get('declaration/statuses', [DeclarationController::class, 'statuses']);
    Route::patch('{id}', [CustomsController::class, 'update']);
});
