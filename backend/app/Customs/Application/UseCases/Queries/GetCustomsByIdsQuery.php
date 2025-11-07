<?php

namespace App\Customs\Application\UseCases\Queries;

use App\Common\Domain\QueryInterface;
use App\Customs\Domain\Policies\CustomsPolicy;
use App\Customs\Domain\Repositories\CustomsRepositoryInterface;

class GetCustomsByIdsQuery implements QueryInterface
{
    private CustomsRepositoryInterface $repository;

    public function __construct(private readonly array $ids)
    {
        $this->repository = app(CustomsRepositoryInterface::class);
    }

    public function handle(): array
    {
        authorize('show', CustomsPolicy::class);

        return $this->repository->findByIds($this->ids);
    }
}
