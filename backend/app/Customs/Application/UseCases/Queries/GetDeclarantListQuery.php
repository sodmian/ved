<?php

namespace App\Customs\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Customs\Domain\Policies\CustomsPolicy;
use App\Customs\Domain\Repositories\DeclarantRepositoryInterface;

class GetDeclarantListQuery implements QueryInterface
{
    private DeclarantRepositoryInterface $repository;

    public function __construct(private readonly int $brokerType)
    {
        $this->repository = app()->make(DeclarantRepositoryInterface::class);
    }

    public function handle(): mixed
    {
        authorize('show', CustomsPolicy::class);

        return $this->repository->findAll($this->brokerType);
    }
}
