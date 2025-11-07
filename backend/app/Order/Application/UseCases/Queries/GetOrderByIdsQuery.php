<?php

namespace App\Order\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Order\Domain\Policies\OrderPolicy;
use App\Order\Domain\Repositories\OrderRepositoryInterface;
use Illuminate\Contracts\Container\BindingResolutionException;

class GetOrderByIdsQuery implements QueryInterface
{
    private OrderRepositoryInterface $repository;

    /**
     * @throws BindingResolutionException
     */
    public function __construct(private readonly array $ids)
    {
        $this->repository = app()->make(OrderRepositoryInterface::class);
    }

    public function handle(): array
    {
        // authorize('show', OrderPolicy::class);

        return $this->repository->findByIds($this->ids);
    }
}
