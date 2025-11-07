<?php

namespace App\User\Domain\Repositories;

use App\User\Infrastructure\EloquentModels\PresetStorageModel;
use Illuminate\Http\Request;

interface PresetRepositoryInterface
{
    public function findById(int $id): PresetStorageModel;

    public function findByKey(string $key): array;

    public function store(Request $request): PresetStorageModel;

    public function update(int $id, array $value): PresetStorageModel;

    public function delete(int $id);
}
