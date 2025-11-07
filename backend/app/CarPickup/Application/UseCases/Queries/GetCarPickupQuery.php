<?php

namespace App\CarPickup\Application\UseCases\Queries;

use App\CarPickup\Domain\Policies\CarPickupPolicy;
use App\CarPickup\Domain\Repositories\CarPickupRepositoryInterface;
use App\Common\Domain\QueryInterface;

class GetCarPickupQuery implements QueryInterface
{
    private CarPickupRepositoryInterface $repository;

    public function __construct()
    {
        $this->repository = app()->make(CarPickupRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('show', CarPickupPolicy::class);

        return $this->repository->findAll();
    }
}
