<?php

namespace App\User\Application\UseCases\Queries;

use App\User\Domain\Repositories\PresetRepositoryInterface;

class FindPresetsByKeyQuery
{
    private PresetRepositoryInterface $presetRepository;

    public function __construct()
    {
        $this->presetRepository = app(PresetRepositoryInterface::class);
    }

    public function handle(string $key): array
    {
        return $this->presetRepository->findByKey($key);
    }
}
