<?php

namespace App\Route\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Route\Domain\Policies\RoutePolicy;
use App\Route\Domain\Repositories\RouteRepositoryInterface;

class GetRouteStatusesQuery implements QueryInterface
{
    private RouteRepositoryInterface $repository;

    public function __construct()
    {
        $this->repository = app()->make(RouteRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('show', RoutePolicy::class);

        return $this->repository->findAllStatuses();
    }
}
