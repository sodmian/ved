<?php

namespace App\User\Application\Providers;

use App\User\Application\Repositories\Eloquent\PresetHistoryRepository;
use App\User\Application\Repositories\Eloquent\PresetRepository;
use App\User\Application\Repositories\Eloquent\UserRepository;
use App\User\Application\Repositories\Local\AvatarRepository;
use App\User\Domain\Repositories\AvatarRepositoryInterface;
use App\User\Domain\Repositories\PresetHistoryRepositoryInterface;
use App\User\Domain\Repositories\PresetRepositoryInterface;
use App\User\Domain\Repositories\UserRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class UserServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->bind(
            AvatarRepositoryInterface::class,
            AvatarRepository::class,
        );

        $this->app->bind(
            PresetHistoryRepositoryInterface::class,
            PresetHistoryRepository::class,
        );

        $this->app->bind(
            PresetRepositoryInterface::class,
            PresetRepository::class,
        );

        $this->app->bind(
            UserRepositoryInterface::class,
            UserRepository::class,
        );
    }
}
