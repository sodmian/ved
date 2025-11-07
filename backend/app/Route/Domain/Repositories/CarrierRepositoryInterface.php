<?php

namespace App\Route\Domain\Repositories;

interface CarrierRepositoryInterface
{
    public function findAll(): array;
}
