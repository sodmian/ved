<?php

namespace App\CarPickup\Application\UseCases\Queries;

use App\CarPickup\Domain\Policies\CarPickupPolicy;
use App\CarPickup\Domain\Repositories\CarPickupRepositoryInterface;
use App\Common\Domain\QueryInterface;

class GetCarPickupByIdQuery implements QueryInterface
{
    private CarPickupRepositoryInterface $repository;

    public function __construct(private readonly int $id)
    {
        $this->repository = app()->make(CarPickupRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('show', CarPickupPolicy::class);

        return $this->repository->findById($this->id);
    }
}
