<?php

namespace App\PivotTable\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\PivotTable\Application\DTO\FilterDTO;
use App\PivotTable\Application\Mappers\FilterMapper;
use App\PivotTable\Application\Repositories\Services\QueryDataCollectionService;
use App\PivotTable\Domain\Policies\PivotTablePolicy;
use App\PivotTable\Domain\Repositories\FilterRepositoryInterface;
use App\PivotTable\Domain\Repositories\PresetRepositoryInterface;
use Illuminate\Support\Facades\DB;

class GetFilterQuery implements QueryInterface
{
    private FilterRepositoryInterface $repository;

    private PresetRepositoryInterface $presetRepository;

    public function __construct(private readonly FilterDTO $filterDTO)
    {
        $this->repository = app(FilterRepositoryInterface::class);
        $this->presetRepository = app(PresetRepositoryInterface::class);
    }

    /**
     * @throws \Exception
     */
    public function handle(): array
    {
        authorize('show', PivotTablePolicy::class);

        return FilterMapper::toRequest(
            $this->repository->handle(
                DB::connection(),
                new QueryDataCollectionService(
                    $this->presetRepository->getByName($this->filterDTO->preset['name'], 'xml'),
                    $this->filterDTO
                ),
                $this->filterDTO
            )
        );
    }
}
