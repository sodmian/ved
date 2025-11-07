<?php

namespace App\PivotTable\Application\Repositories;

use App\PivotTable\Application\Repositories\Services\PivotTableQueryService;
use App\PivotTable\Application\Repositories\Services\QueryDataCollectionService;
use App\PivotTable\Domain\Repositories\PivotTableRepositoryInterface;

final class PivotTableRepository implements PivotTableRepositoryInterface
{
    public function handle($connection, $preset, $pivotTableDTO): array
    {
        try {
            return (new PivotTableQueryService())->createQuery(
                $connection,
                new QueryDataCollectionService($preset, $pivotTableDTO)
            )->execute();
        } catch (\Exception $e) {
            throw new \DomainException($e->getMessage());
        }
    }

    public function handleUpdate($connection, $preset, $pivotTableDTOs): array
    {
        try {
            return array_map(fn ($pivotTableDTO) => (new PivotTableQueryService())->createQuery(
                $connection,
                new QueryDataCollectionService($preset, $pivotTableDTO)
            )->execute(), $pivotTableDTOs);
        } catch (\Exception $e) {
            throw new \DomainException($e->getMessage());
        }
    }
}
