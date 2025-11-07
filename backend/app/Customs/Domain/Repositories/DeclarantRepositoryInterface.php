<?php

namespace App\Customs\Domain\Repositories;

interface DeclarantRepositoryInterface
{
    public function findAll(int $type): array;

    public function findAllTypes(): array;
}
