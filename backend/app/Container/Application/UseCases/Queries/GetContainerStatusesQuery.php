<?php

namespace App\Container\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Container\Domain\Policies\ContainerPolicy;
use App\Container\Domain\Repositories\ContainerRepositoryInterface;

class GetContainerStatusesQuery implements QueryInterface
{
    private ContainerRepositoryInterface $repository;

    public function __construct()
    {
        $this->repository = app()->make(ContainerRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('show', ContainerPolicy::class);

        return $this->repository->findAllStatuses();
    }
}
