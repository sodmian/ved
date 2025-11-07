<?php

namespace App\PivotTable\Domain\Model;

use App\Common\Domain\AggregateRoot;
use App\PivotTable\Application\Repositories\Services\TableCreationService;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Columns;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Description;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Keys;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Name;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Table;
use App\PivotTable\Domain\Repositories\PresetRepositoryInterface;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

final class Preset extends AggregateRoot
{
    /**
     * @throws BindingResolutionException
     */
    public function __construct(
        public readonly Name $name,
        public readonly Description $description,
        public readonly Table $table,
        public readonly Columns $columns,
        public readonly Keys $keys
    ) {
        $this->afterInstantiation(DB::connection());
    }

    /**
     * @throws BindingResolutionException
     */
    private function afterInstantiation(Connection $connection): void
    {
        $this->createTableIfNotExists($connection);
        $this->fillColumnsWithDataTypes($connection);
    }

    private function createTableIfNotExists(Connection $connection): void
    {
        TableCreationService::createIfNotExists($connection, $this->table);
    }

    /**
     * @throws BindingResolutionException
     */
    private function fillColumnsWithDataTypes(Connection $connection): void
    {
        $this->columns->fillColumns(
            app()
                ->make(PresetRepositoryInterface::class)
                ->getColumnsDataTypeFromTableSchema($connection, $this->table)
        );
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'table' => $this->table,
            'columns' => $this->columns,
            'keys' => $this->keys,
        ];
    }
}
