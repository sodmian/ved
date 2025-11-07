<?php

namespace App\User\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\User\Domain\Model\User;
use App\User\Domain\Policies\UserPolicy;
use App\User\Domain\Repositories\UserRepositoryInterface;

class FindUserByIdQuery implements QueryInterface
{
    private UserRepositoryInterface $repository;

    public function __construct(private readonly int $id)
    {
        $this->repository = app(UserRepositoryInterface::class);
    }

    public function handle(): User
    {
        authorize('findById', UserPolicy::class);

        return $this->repository->findById($this->id);
    }
}
