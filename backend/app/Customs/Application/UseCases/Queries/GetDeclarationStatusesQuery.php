<?php

namespace App\Customs\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Customs\Domain\Policies\CustomsPolicy;
use App\Customs\Domain\Repositories\DeclarationRepositoryInterface;

class GetDeclarationStatusesQuery implements QueryInterface
{
    private DeclarationRepositoryInterface $repository;

    public function __construct()
    {
        $this->repository = app(DeclarationRepositoryInterface::class);
    }

    public function handle(): mixed
    {
        authorize('show', CustomsPolicy::class);

        return $this->repository->findAllStatuses();
    }
}
