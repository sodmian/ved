<?php

namespace App\Order\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Order\Domain\Policies\OrderPolicy;
use App\Order\Domain\Repositories\OrderRepositoryInterface;

class GetOrderBySearchTextQuery implements QueryInterface
{
    private OrderRepositoryInterface $repository;

    public function __construct(private readonly string $searchText)
    {
        $this->repository = app()->make(OrderRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('show', OrderPolicy::class);

        return $this->repository->findBySearchText($this->searchText);
    }
}
