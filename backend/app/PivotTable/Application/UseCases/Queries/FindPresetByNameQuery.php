<?php

namespace App\PivotTable\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\PivotTable\Domain\Policies\PivotTablePolicy;
use App\PivotTable\Domain\Repositories\PresetRepositoryInterface;

class FindPresetByNameQuery implements QueryInterface
{
    private PresetRepositoryInterface $repository;

    public function __construct(private readonly string $name)
    {
        $this->repository = app(PresetRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('show', PivotTablePolicy::class);

        return $this->repository->getByName($this->name, 'xml')->toArray();
    }
}
