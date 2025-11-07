<?php

namespace App\Insurance\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Insurance\Domain\Policies\InsurancePolicy;
use App\Insurance\Domain\Repositories\InsuranceRepositoryInterface;

class GetInsuranceByIdsQuery implements QueryInterface
{
    private InsuranceRepositoryInterface $repository;

    public function __construct(private readonly array $ids)
    {
        $this->repository = app(InsuranceRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('show', InsurancePolicy::class);

        return $this->repository->findByIds($this->ids);
    }
}
