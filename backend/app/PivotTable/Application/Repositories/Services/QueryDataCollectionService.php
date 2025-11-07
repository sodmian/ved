<?php

namespace App\PivotTable\Application\Repositories\Services;

use App\PivotTable\Application\DTO\FilterDTO;
use App\PivotTable\Application\DTO\PivotTableDTO;
use App\PivotTable\Domain\Model\Preset;

final class QueryDataCollectionService
{
    public function __construct(
        public readonly Preset $preset,
        public readonly PivotTableDTO|FilterDTO $dto,
    ) {
    }

    public function collect(): array
    {
        $data = [
            'table' => $this->createTableData(),
            'schema' => $this->createSchemaData(),
        ];

        if ($this->dto instanceof PivotTableDTO) {
            $rows = $this->dto->selected['table']['rows'] ?? [];
            $columns = $this->dto->selected['table']['columns'] ?? [];

            $data = array_merge($data, [
                'rows' => $this->createRowsOrColumnsData($rows),
                'columns' => $this->createRowsOrColumnsData($columns),
                'values' => $this->createValuesData(),
                'filters' => $this->createFiltersData(),
            ]);
        }

        return $data;
    }

    private function createTableData(): string
    {
        return $this->preset->table;
    }

    private function createSchemaData(): array
    {
        return $this->preset->columns->jsonSerialize();
    }

    private function createRowsOrColumnsData(array $rowsOrColumns): array
    {
        $list = $item = [];

        if (isset($rowsOrColumns['data'])) {
            $dataIndex = $rowsOrColumns['dataIndex'];
            $list = array_slice($rowsOrColumns['data'], 0, $dataIndex + 1);
            $item = $list[$dataIndex];
        }

        return [
            'list' => $list,
            'item' => $item,
        ];
    }

    private function createValuesData(): array
    {
        return $this->dto->selected['table']['values'] ?? [];
    }

    private function createFiltersData(): array
    {
        return $this->dto->selected['filters'] ?? [];
    }
}
