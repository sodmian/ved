<?php

namespace App\Container\Application\Providers;

use App\Container\Application\Repositories\ContainerRepository;
use App\Container\Domain\Repositories\ContainerRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class ContainerServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(
            ContainerRepositoryInterface::class,
            ContainerRepository::class,
        );
    }
}
