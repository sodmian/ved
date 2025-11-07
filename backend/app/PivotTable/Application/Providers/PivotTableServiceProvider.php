<?php

namespace App\PivotTable\Application\Providers;

use App\PivotTable\Application\Repositories\FilterRepository;
use App\PivotTable\Application\Repositories\PivotTableRepository;
use App\PivotTable\Application\Repositories\PresetRepository;
use App\PivotTable\Domain\Repositories\FilterRepositoryInterface;
use App\PivotTable\Domain\Repositories\PivotTableRepositoryInterface;
use App\PivotTable\Domain\Repositories\PresetRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class PivotTableServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            FilterRepositoryInterface::class,
            FilterRepository::class,
        );

        $this->app->bind(
            PresetRepositoryInterface::class,
            PresetRepository::class,
        );

        $this->app->bind(
            PivotTableRepositoryInterface::class,
            PivotTableRepository::class,
        );
    }
}
