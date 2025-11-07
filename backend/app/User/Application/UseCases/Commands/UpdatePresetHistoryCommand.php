<?php

namespace App\User\Application\UseCases\Commands;

use App\User\Domain\Repositories\PresetHistoryRepositoryInterface;
use App\User\Infrastructure\EloquentModels\PresetStorageUsageHistoryModel;

class UpdatePresetHistoryCommand
{
    private PresetHistoryRepositoryInterface $presetHistoryRepository;

    public function __construct()
    {
        $this->presetHistoryRepository = \app(PresetHistoryRepositoryInterface::class);
    }

    public function execute(int $id): PresetStorageUsageHistoryModel
    {
        return $this->presetHistoryRepository->update($id);
    }
}
