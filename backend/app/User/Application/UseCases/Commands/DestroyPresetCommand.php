<?php

namespace App\User\Application\UseCases\Commands;

use App\User\Domain\Repositories\PresetRepositoryInterface;

class DestroyPresetCommand
{
    private PresetRepositoryInterface $presetRepository;

    public function __construct()
    {
        $this->presetRepository = \app(PresetRepositoryInterface::class);
    }

    public function execute(int $id): void
    {
        $this->presetRepository->delete($id);
    }
}
