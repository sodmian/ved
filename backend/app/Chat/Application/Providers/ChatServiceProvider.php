<?php

declare(strict_types=1);

namespace App\Chat\Application\Providers;

use App\Chat\Application\Repositories\ChatMessagesRepository;
use App\Chat\Domain\Repositories\ChatMessagesRepositoryInterface;
use Illuminate\Support\ServiceProvider;

final class ChatServiceProvider extends ServiceProvider
{
    final public function register(): void
    {
        $this->app->bind(
            ChatMessagesRepositoryInterface::class,
            ChatMessagesRepository::class,
        );
    }
}
