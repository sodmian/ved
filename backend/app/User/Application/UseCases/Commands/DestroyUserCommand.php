<?php

namespace App\User\Application\UseCases\Commands;

use App\Common\Domain\CommandInterface;
use App\User\Domain\Policies\UserPolicy;
use App\User\Domain\Repositories\UserRepositoryInterface;

class DestroyUserCommand implements CommandInterface
{
    private UserRepositoryInterface $repository;

    public function __construct(private readonly int $id)
    {
        $this->repository = app(UserRepositoryInterface::class);
    }

    public function execute(): void
    {
        authorize('delete', UserPolicy::class);
        $this->repository->delete($this->id);
    }
}
