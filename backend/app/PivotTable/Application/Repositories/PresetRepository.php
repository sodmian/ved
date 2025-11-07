<?php

namespace App\PivotTable\Application\Repositories;

use App\PivotTable\Domain\Model\Preset;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Table;
use App\PivotTable\Domain\Repositories\PresetRepositoryInterface;
use App\PivotTable\Domain\Services\PresetCreationService;
use Illuminate\Database\Connection;

final class PresetRepository implements PresetRepositoryInterface
{
    public function getByName(string $name, string $source = 'xml'): Preset
    {
        try {
            return match ($source) {
                'xml' => (new PresetCreationService())->createFromXML($name),
                default => throw new \DomainException('Preset source not found'),
            };
        } catch (\Exception $e) {
            throw new \DomainException($e->getMessage());
        }
    }

    public function getColumnsDataTypeFromTableSchema(Connection $connection, Table $table): array
    {
        return $connection
            ->table('information_schema.columns')
            ->selectRaw('column_name, data_type')
            ->where(['table_schema' => $connection->getDatabaseName(), 'table_name' => $table])
            ->get()
            ->toArray();
    }
}
