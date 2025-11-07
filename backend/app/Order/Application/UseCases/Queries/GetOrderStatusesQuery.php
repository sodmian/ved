<?php

namespace App\Order\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Order\Domain\Repositories\OrderRepositoryInterface;

class GetOrderStatusesQuery implements QueryInterface
{
    private OrderRepositoryInterface $repository;

    public function __construct()
    {
        $this->repository = app()->make(OrderRepositoryInterface::class);
    }

    public function handle(): array
    {
        return $this->repository->findAllStatuses();
    }
}
