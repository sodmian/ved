<?php

namespace App\User\Application\UseCases\Queries;

use App\User\Domain\Repositories\PresetRepositoryInterface;
use App\User\Infrastructure\EloquentModels\PresetStorageModel;

class FindPresetByIdQuery
{
    private PresetRepositoryInterface $presetRepository;

    public function __construct()
    {
        $this->presetRepository = app(PresetRepositoryInterface::class);
    }

    public function handle(int $id): PresetStorageModel
    {
        return $this->presetRepository->findById($id);
    }
}
