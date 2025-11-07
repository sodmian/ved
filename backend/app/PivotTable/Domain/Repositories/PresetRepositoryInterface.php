<?php

namespace App\PivotTable\Domain\Repositories;

use App\PivotTable\Domain\Model\Preset;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Table;
use Illuminate\Database\Connection;

interface PresetRepositoryInterface
{
    public function getByName(
        string $name,
        string $source
    ): Preset;

    public function getColumnsDataTypeFromTableSchema(
        Connection $connection,
        Table $table
    ): array;
}
