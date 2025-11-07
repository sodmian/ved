<?php

namespace App\PivotTable\Domain\Repositories;

use App\PivotTable\Application\DTO\FilterDTO;
use App\PivotTable\Application\Repositories\Services\QueryDataCollectionService;
use Illuminate\Database\Connection;

interface FilterRepositoryInterface
{
    public function handle(
        Connection $connection,
        QueryDataCollectionService $service,
        FilterDTO $filterDTO
    ): array;
}
