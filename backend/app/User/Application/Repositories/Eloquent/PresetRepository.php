<?php

namespace App\User\Application\Repositories\Eloquent;

use App\User\Domain\Repositories\PresetHistoryRepositoryInterface;
use App\User\Domain\Repositories\PresetRepositoryInterface;
use App\User\Infrastructure\EloquentModels\PresetStorageModel;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// todo Определиться с вариантом связи моделей. Убрать отдельное действие по обновлению времени использования
class PresetRepository implements PresetRepositoryInterface
{
    protected PresetHistoryRepositoryInterface $presetHistoryRepository;

    protected ?Authenticatable $user;

    public function __construct()
    {
        $this->user = Auth::getUser();
        $this->presetHistoryRepository = app(PresetHistoryRepositoryInterface::class);
    }

    public function findById(int $id): PresetStorageModel
    {
        return PresetStorageModel::findOrFail($id);
    }

    /**
     * Проверяет уникальность связки key+description для этого пользователя.
     */
    public function isUniqPresetForThisUser(string $description, string $key, int $userId): bool
    {
        return !PresetStorageModel::where([
            ['user_id', '=', $userId], ['key', '=', $key], ['description', '=', $description],
        ])->exists();
    }

    public function findByKey(string $key): array
    {
        /** @var UserLegacyEloquentModel $user */
        $user = $this->user;

        return DB::select(
            'SELECT u.*, h.used_at FROM user_preset_storage u
            LEFT JOIN user_preset_storage_usage_history h ON (h.user_preset_storage_id = u.id AND h.user_id = ?)
            WHERE u.key = ?  AND (u.user_id = ? OR u.user_id IS NULL)
            ORDER BY h.used_at DESC',
            [$user->f_id, $key, $user->f_id]
        );
    }

    public function update(int $id, array $value): PresetStorageModel
    {
        $preset = $this->findById($id);
        $preset->value = $value;
        $preset->save();
        $preset->used_at = Carbon::now();

        return $preset;
    }

    public function delete(int $id): mixed
    {
        /** @var UserLegacyEloquentModel $user */
        $user = $this->user;

        return PresetStorageModel::where([
            ['user_id', '=', $user->f_id],
            ['id', '=', $id],
        ])->delete();
    }

    public function store(Request $request): PresetStorageModel
    {
        /** @var UserLegacyEloquentModel $user */
        $user = $this->user;
        /** @var PresetStorageModel $preset */
        $preset = PresetStorageModel::create([
            'user_id' => $user->f_id,
            'description' => $request->get('description'),
            'key' => $request->get('key'),
            'value' => $request->get('value'),
        ]);
        $this->presetHistoryRepository->update($preset->id);
        $preset->used_at = Carbon::now();

        return $preset;
    }
}
