<?php

namespace App\Container\Domain\Repositories;

interface ContainerRepositoryInterface
{
    public function findAllStatuses(): array;
}
