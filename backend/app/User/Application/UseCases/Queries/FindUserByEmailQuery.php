<?php

namespace App\User\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\User\Domain\Policies\UserPolicy;
use App\User\Domain\Repositories\UserRepositoryInterface;

class FindUserByEmailQuery implements QueryInterface
{
    private UserRepositoryInterface $repository;

    public function __construct(private readonly string $email)
    {
        $this->repository = app(UserRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('findByEmail', UserPolicy::class);

        return $this->repository->findByEmail($this->email)->toArray();
    }
}
