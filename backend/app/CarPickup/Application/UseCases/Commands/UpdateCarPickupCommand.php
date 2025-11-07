<?php

namespace App\CarPickup\Application\UseCases\Commands;

use App\CarPickup\Domain\Policies\CarPickupPolicy;
use App\CarPickup\Domain\Repositories\CarPickupRepositoryInterface;
use App\Common\Domain\CommandInterface;
use Illuminate\Http\Request;

class UpdateCarPickupCommand implements CommandInterface
{
    private CarPickupRepositoryInterface $repository;

    public function __construct(
        private readonly int $id,
        private readonly Request $request
    ) {
        $this->repository = app()->make(CarPickupRepositoryInterface::class);
    }

    public function execute(): array
    {
        authorize('show', CarPickupPolicy::class);

        return $this->repository->update($this->id, $this->request['key'], $this->request['value']);
    }
}
