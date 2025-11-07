<?php

namespace App\User\Application\Repositories\Eloquent;

use App\User\Domain\Repositories\PresetHistoryRepositoryInterface;
use App\User\Infrastructure\EloquentModels\PresetStorageUsageHistoryModel;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;

class PresetHistoryRepository implements PresetHistoryRepositoryInterface
{
    protected ?Authenticatable $user;

    public function __construct()
    {
        $this->user = Auth::getUser();
    }

    public function update($id): PresetStorageUsageHistoryModel
    {
        /** @var UserLegacyEloquentModel $user */
        $user = $this->user;

        return PresetStorageUsageHistoryModel::updateOrCreate(
            ['user_preset_storage_id' => $id, 'user_id' => $user->f_id],
            ['used_at' => Carbon::now()]
        );
    }
}
