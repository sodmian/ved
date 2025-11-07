<?php

namespace App\Order\Application\Providers;

use App\Order\Application\Repositories\OrderRepository;
use App\Order\Domain\Repositories\OrderRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class OrderServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(
            OrderRepositoryInterface::class,
            OrderRepository::class,
        );
    }
}
