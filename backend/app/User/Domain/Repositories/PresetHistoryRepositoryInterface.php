<?php

namespace App\User\Domain\Repositories;

use App\User\Infrastructure\EloquentModels\PresetStorageUsageHistoryModel;

interface PresetHistoryRepositoryInterface
{
    public function update(int $id): PresetStorageUsageHistoryModel;
}
