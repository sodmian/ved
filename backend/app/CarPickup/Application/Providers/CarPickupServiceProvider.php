<?php

namespace App\CarPickup\Application\Providers;

use App\CarPickup\Application\Repositories\CarPickupRepository;
use App\CarPickup\Application\Repositories\RailwayTrackingRepository;
use App\CarPickup\Domain\Repositories\CarPickupRepositoryInterface;
use App\CarPickup\Domain\Repositories\RailwayTrackingRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class CarPickupServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(
            CarPickupRepositoryInterface::class,
            CarPickupRepository::class,
        );

        $this->app->bind(
            RailwayTrackingRepositoryInterface::class,
            RailwayTrackingRepository::class,
        );
    }
}
