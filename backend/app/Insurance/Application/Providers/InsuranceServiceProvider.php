<?php

namespace App\Insurance\Application\Providers;

use App\Insurance\Application\Repositories\InsuranceRepository;
use App\Insurance\Domain\Repositories\InsuranceRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class InsuranceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            InsuranceRepositoryInterface::class,
            InsuranceRepository::class,
        );
    }
}
