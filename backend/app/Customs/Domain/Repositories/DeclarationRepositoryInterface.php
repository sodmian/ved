<?php

namespace App\Customs\Domain\Repositories;

interface DeclarationRepositoryInterface
{
    public function findAllStatuses(): array;
}
