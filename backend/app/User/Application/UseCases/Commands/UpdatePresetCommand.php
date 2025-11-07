<?php

namespace App\User\Application\UseCases\Commands;

use App\User\Domain\Repositories\PresetHistoryRepositoryInterface;
use App\User\Domain\Repositories\PresetRepositoryInterface;
use App\User\Infrastructure\EloquentModels\PresetStorageModel;
use Illuminate\Http\Request;

class UpdatePresetCommand
{
    private PresetHistoryRepositoryInterface $presetHistoryRepository;

    private PresetRepositoryInterface $presetRepository;

    public function __construct()
    {
        $this->presetHistoryRepository = \app(PresetHistoryRepositoryInterface::class);
        $this->presetRepository = \app(PresetRepositoryInterface::class);
    }

    public function execute(int $id, Request $request): PresetStorageModel
    {
        $this->presetHistoryRepository->update($id);

        return $this->presetRepository->update($id, $request->get('value'));
    }
}
