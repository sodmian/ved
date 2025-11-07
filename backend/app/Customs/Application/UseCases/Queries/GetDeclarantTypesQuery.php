<?php

namespace App\Customs\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Customs\Domain\Policies\CustomsPolicy;
use App\Customs\Domain\Repositories\DeclarantRepositoryInterface;

class GetDeclarantTypesQuery implements QueryInterface
{
    private DeclarantRepositoryInterface $repository;

    public function __construct()
    {
        $this->repository = app()->make(DeclarantRepositoryInterface::class);
    }

    public function handle(): mixed
    {
        authorize('show', CustomsPolicy::class);

        return $this->repository->findAllTypes();
    }
}
