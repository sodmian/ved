<?php

namespace App\Route\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Route\Domain\Policies\CarrierPolicy;
use App\Route\Domain\Repositories\CarrierRepositoryInterface;

class GetCarrierListQuery implements QueryInterface
{
    private CarrierRepositoryInterface $repository;

    public function __construct()
    {
        $this->repository = \app()->make(CarrierRepositoryInterface::class);
    }

    public function handle(): array
    {
        \authorize('show', CarrierPolicy::class);

        return $this->repository->findAll();
    }
}
