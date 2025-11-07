<?php

namespace App\User\Application\UseCases\Commands;

use App\User\Application\Repositories\Eloquent\PresetRepository;
use App\User\Domain\Repositories\PresetRepositoryInterface;
use App\User\Infrastructure\EloquentModels\PresetStorageModel;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StorePresetCommand
{
    private PresetRepositoryInterface $presetRepository;

    private ?Authenticatable $user;

    public function __construct()
    {
        $this->presetRepository = \app(PresetRepositoryInterface::class);
        /** @var UserLegacyEloquentModel $user */
        $user = Auth::getUser();
        $this->user = $user;
    }

    /**
     * @throws \DomainException
     */
    public function execute(Request $request): PresetStorageModel
    {
        /** @var UserLegacyEloquentModel $user */
        $user = $this->user;
        /** @var PresetRepository $presetRepository */
        $presetRepository = $this->presetRepository;
        if (
            !$presetRepository->isUniqPresetForThisUser(
                $request->get('description'),
                $request->get('key'),
                $user->f_id
            )
        ) {
            throw new \DomainException('Дубликат записи');
        }

        return $this->presetRepository->store($request);
    }
}
