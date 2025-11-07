<?php

namespace App\PivotTable\Domain\Repositories;

use App\PivotTable\Application\DTO\PivotTableDTO;
use App\PivotTable\Domain\Model\Preset;
use Illuminate\Database\Connection;

interface PivotTableRepositoryInterface
{
    public function handle(
        Connection $connection,
        Preset $preset,
        PivotTableDTO $pivotTableDTO,
    ): array;

    /** @param  PivotTableDTO[]  $pivotTableDTOs */
    public function handleUpdate(
        Connection $connection,
        Preset $preset,
        array $pivotTableDTOs
    ): array;
}
