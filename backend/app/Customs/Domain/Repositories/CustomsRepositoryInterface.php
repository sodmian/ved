<?php

namespace App\Customs\Domain\Repositories;

interface CustomsRepositoryInterface
{
    public function findAll(): array;

    public function findById(int $id): array;

    public function findByIds(array $ids): array;

    public function update(int $id, string $key, mixed $value): array;
}
