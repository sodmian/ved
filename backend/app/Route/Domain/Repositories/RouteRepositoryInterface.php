<?php

namespace App\Route\Domain\Repositories;

interface RouteRepositoryInterface
{
    public function findAllStatuses(): array;

    public function findAllTypes(): array;
}
