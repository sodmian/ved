<?php

namespace App\Customs\Application\Providers;

use App\Customs\Application\Repositories\CustomsRepository;
use App\Customs\Application\Repositories\DeclarantRepository;
use App\Customs\Application\Repositories\DeclarationRepository;
use App\Customs\Domain\Repositories\CustomsRepositoryInterface;
use App\Customs\Domain\Repositories\DeclarantRepositoryInterface;
use App\Customs\Domain\Repositories\DeclarationRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class CustomsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            CustomsRepositoryInterface::class,
            CustomsRepository::class,
        );

        $this->app->bind(
            DeclarantRepositoryInterface::class,
            DeclarantRepository::class,
        );

        $this->app->bind(
            DeclarationRepositoryInterface::class,
            DeclarationRepository::class,
        );
    }
}
