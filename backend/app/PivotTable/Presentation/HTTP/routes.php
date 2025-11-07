<?php

use App\PivotTable\Presentation\HTTP\FilterController;
use App\PivotTable\Presentation\HTTP\PivotTableController;
use App\PivotTable\Presentation\HTTP\PresetController;
use Illuminate\Support\Facades\Route;

Route::prefix('pivot-table')
    ->group(function () {
        Route::get('', [PivotTableController::class, 'index']);
        Route::get('filter', [FilterController::class, 'index']);
        Route::get('preset/{name}', [PresetController::class, 'index']);
        Route::post('update', [PivotTableController::class, 'update']);
    });
