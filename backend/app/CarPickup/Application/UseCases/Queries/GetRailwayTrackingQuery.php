<?php

namespace App\CarPickup\Application\UseCases\Queries;

use App\CarPickup\Domain\Policies\RailwayTrackingPolicy;
use App\CarPickup\Domain\Repositories\RailwayTrackingRepositoryInterface;
use App\Common\Domain\QueryInterface;

class GetRailwayTrackingQuery implements QueryInterface
{
    private RailwayTrackingRepositoryInterface $repository;

    public function __construct()
    {
        $this->repository = app()->make(RailwayTrackingRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('show', RailwayTrackingPolicy::class);

        return $this->repository->findAll();
    }
}
