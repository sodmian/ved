<?php

namespace App\PivotTable\Domain\Services;

use App\PivotTable\Application\DTO\PivotTableDTO;
use App\PivotTable\Domain\Repositories\PivotTableRepositoryInterface;
use App\PivotTable\Domain\Repositories\PresetRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class PivotTableCreationService
{
    public static function create(
        PivotTableRepositoryInterface $pivotTableRepository,
        PresetRepositoryInterface $presetRepository,
        PivotTableDTO $pivotTableDTO
    ): array {
        return $pivotTableRepository->handle(
            DB::connection(),
            $presetRepository->getByName($pivotTableDTO->preset['name'], 'xml'),
            $pivotTableDTO
        );
    }

    /** @param  PivotTableDTO[]  $pivotTableDTOs */
    public static function update(
        PivotTableRepositoryInterface $pivotTableRepository,
        PresetRepositoryInterface $presetRepository,
        array $pivotTableDTOs
    ): array {
        return $pivotTableRepository->handleUpdate(
            DB::connection(),
            $presetRepository->getByName($pivotTableDTOs[0]->preset['name'], 'xml'),
            $pivotTableDTOs
        );
    }
}
