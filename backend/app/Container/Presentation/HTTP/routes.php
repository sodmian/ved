<?php

use App\Container\Presentation\HTTP\ContainerController;
use Illuminate\Support\Facades\Route;

Route::prefix('container')->group(function () {
    Route::get('statuses', [ContainerController::class, 'statuses']);
});
