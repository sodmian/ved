<?php

namespace App\Insurance\Domain\Repositories;

interface InsuranceRepositoryInterface
{
    public function findAll(): array;

    public function findAllStatuses(): array;

    public function findById(int $id): array;

    public function findByIds(array $ids): array;

    public function update(int $id, string $key, mixed $value): array;
}
