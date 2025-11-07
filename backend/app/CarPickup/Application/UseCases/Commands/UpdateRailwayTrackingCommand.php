<?php

namespace App\CarPickup\Application\UseCases\Commands;

use App\CarPickup\Domain\Policies\RailwayTrackingPolicy;
use App\CarPickup\Domain\Repositories\RailwayTrackingRepositoryInterface;
use App\Common\Domain\CommandInterface;
use Illuminate\Http\Request;

class UpdateRailwayTrackingCommand implements CommandInterface
{
    private RailwayTrackingRepositoryInterface $repository;

    public function __construct(
        private readonly int $id,
        private readonly Request $request
    ) {
        $this->repository = app()->make(RailwayTrackingRepositoryInterface::class);
    }

    public function execute(): array
    {
        authorize('show', RailwayTrackingPolicy::class);

        return $this->repository->update($this->id, $this->request['key'], $this->request['value']);
    }
}
