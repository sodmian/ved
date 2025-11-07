<?php

namespace App\Route\Application\Providers;

use App\Route\Application\Repositories\CarrierRepository;
use App\Route\Application\Repositories\RouteRepository;
use App\Route\Domain\Repositories\CarrierRepositoryInterface;
use App\Route\Domain\Repositories\RouteRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class RouteServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(
            CarrierRepositoryInterface::class,
            CarrierRepository::class,
        );

        $this->app->bind(
            RouteRepositoryInterface::class,
            RouteRepository::class,
        );
    }
}
