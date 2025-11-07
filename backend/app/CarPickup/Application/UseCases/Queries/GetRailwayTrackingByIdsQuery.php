<?php

namespace App\CarPickup\Application\UseCases\Queries;

use App\CarPickup\Domain\Policies\RailwayTrackingPolicy;
use App\CarPickup\Domain\Repositories\RailwayTrackingRepositoryInterface;
use App\Common\Domain\QueryInterface;

class GetRailwayTrackingByIdsQuery implements QueryInterface
{
    private RailwayTrackingRepositoryInterface $repository;

    public function __construct(private readonly array $ids)
    {
        $this->repository = app()->make(RailwayTrackingRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('show', RailwayTrackingPolicy::class);

        return $this->repository->findByIds($this->ids);
    }
}
