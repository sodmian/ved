<?php

namespace App\Customs\Application\UseCases\Commands;

use App\Common\Domain\CommandInterface;
use App\Customs\Domain\Policies\CustomsPolicy;
use App\Customs\Domain\Repositories\CustomsRepositoryInterface;
use Illuminate\Http\Request;

class UpdateCustomsCommand implements CommandInterface
{
    private CustomsRepositoryInterface $repository;

    public function __construct(
        private readonly int $id,
        private readonly Request $request
    ) {
        $this->repository = app(CustomsRepositoryInterface::class);
    }

    public function execute(): array
    {
        authorize('show', CustomsPolicy::class);

        return $this->repository->update($this->id, $this->request['key'], $this->request['value']);
    }
}
