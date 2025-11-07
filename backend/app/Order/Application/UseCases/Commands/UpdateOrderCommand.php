<?php

namespace App\Order\Application\UseCases\Commands;

use App\Common\Domain\CommandInterface;
use App\Order\Domain\Policies\OrderPolicy;
use App\Order\Domain\Repositories\OrderRepositoryInterface;
use Illuminate\Http\Request;

class UpdateOrderCommand implements CommandInterface
{
    private OrderRepositoryInterface $repository;

    public function __construct(
        private readonly int $id,
        private readonly Request $request
    ) {
        $this->repository = app()->make(OrderRepositoryInterface::class);
    }

    public function execute(): array
    {
        authorize('show', OrderPolicy::class);

        return $this->repository->update($this->id, $this->request['key'], $this->request['value']);
    }
}
