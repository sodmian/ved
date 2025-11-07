<?php

namespace App\User\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\User\Domain\Policies\UserPolicy;
use App\User\Domain\Repositories\UserRepositoryInterface;

class FindAllUsersQuery implements QueryInterface
{
    private UserRepositoryInterface $repository;

    public function __construct()
    {
        $this->repository = app(UserRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('findAll', UserPolicy::class);

        return $this->repository->findAll();
    }
}
