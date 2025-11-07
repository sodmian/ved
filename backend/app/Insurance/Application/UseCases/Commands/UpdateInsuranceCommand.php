<?php

namespace App\Insurance\Application\UseCases\Commands;

use App\Common\Domain\CommandInterface;
use App\Insurance\Domain\Policies\InsurancePolicy;
use App\Insurance\Domain\Repositories\InsuranceRepositoryInterface;
use Illuminate\Http\Request;

class UpdateInsuranceCommand implements CommandInterface
{
    private InsuranceRepositoryInterface $repository;

    public function __construct(
        private readonly int $id,
        private readonly Request $request
    ) {
        $this->repository = app(InsuranceRepositoryInterface::class);
    }

    public function execute(): array
    {
        authorize('show', InsurancePolicy::class);

        return $this->repository->update($this->id, $this->request['key'], $this->request['value']);
    }
}
