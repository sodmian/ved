<?php

namespace App\PivotTable\Application\UseCases\Queries;

use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Common\Domain\QueryInterface;
use App\PivotTable\Application\DTO\PivotTableDTO;
use App\PivotTable\Application\Mappers\PivotTableMapper;
use App\PivotTable\Domain\Policies\PivotTablePolicy;
use App\PivotTable\Domain\Repositories\PivotTableRepositoryInterface;
use App\PivotTable\Domain\Repositories\PresetRepositoryInterface;
use App\PivotTable\Domain\Services\PivotTableCreationService;
use Illuminate\Contracts\Container\BindingResolutionException;

class GetPivotTableCollectionQuery implements QueryInterface
{
    /** @param  PivotTableDTO[]  $pivotTableDTOs */
    public function __construct(private readonly array $pivotTableDTOs)
    {
    }

    /**
     * @throws BindingResolutionException
     * @throws UnauthorizedUserException
     */
    public function handle(): array
    {
        authorize('show', PivotTablePolicy::class);

        return PivotTableMapper::toUpdateRequest(
            PivotTableCreationService::update(
                app()->make(PivotTableRepositoryInterface::class),
                app()->make(PresetRepositoryInterface::class),
                $this->pivotTableDTOs
            )
        );
    }
}
