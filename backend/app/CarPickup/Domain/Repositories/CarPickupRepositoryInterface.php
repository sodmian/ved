<?php

namespace App\CarPickup\Domain\Repositories;

interface CarPickupRepositoryInterface
{
    public function findAll(): array;

    public function findById(int $id): array;

    public function findByIds(array $ids): array;

    public function update(int $id, string $key, mixed $value): array;
}
