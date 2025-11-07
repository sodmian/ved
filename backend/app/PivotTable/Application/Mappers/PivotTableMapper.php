<?php

namespace App\PivotTable\Application\Mappers;

use App\PivotTable\Application\DTO\PivotTableDTO;
use App\PivotTable\Application\Repositories\Services\PivotTableQueryService;
use App\PivotTable\Domain\Model\ValueObjects\Preset\Keys;
use Illuminate\Http\Request;

class PivotTableMapper
{
    private const COLUMN_ROWS_KEY = PivotTableQueryService::COLUMN_ROWS_KEY;

    private const COLUMN_TYPES_KEY = PivotTableQueryService::COLUMN_TYPES_KEY;

    private const COLUMN_VALUES_KEY = PivotTableQueryService::COLUMN_VALUES_KEY;

    private const TYPE_COLUMNS = PivotTableQueryService::TYPE_COLUMNS;

    private const TYPE_ROW = PivotTableQueryService::TYPE_ROW;

    private const TYPE_TOTAL = PivotTableQueryService::TYPE_TOTAL;

    private const DATA_SOURCE = 'dataSource';

    private const V_BAR_KEY = Keys::V_BAR_KEY;

    public static function fromRequest(Request $request): PivotTableDTO
    {
        return new PivotTableDTO(
            preset: $request->get('preset'),
            selected: $request->get('selected'),
        );
    }

    /** @return PivotTableDTO[] */
    public static function fromUpdateRequest(Request $request): array
    {
        return array_map(fn ($item) => self::fromRequest(new Request($item)), $request->all());
    }

    public static function toRequest(array $array): array
    {
        /** @var array{columns?: mixed, dataSource?: mixed, total?: mixed} */
        $result = [];

        foreach (json_decode(json_encode($array), true) as $row) {
            if (!$row[self::COLUMN_ROWS_KEY] && !$row[self::COLUMN_VALUES_KEY]) {
                continue;
            }

            $values = json_decode($row[self::COLUMN_VALUES_KEY], true);
            switch ($row[self::COLUMN_TYPES_KEY]) {
                case self::TYPE_ROW:
                    $rowPoint = &$result[self::DATA_SOURCE][];
                    $rowPoint[self::COLUMN_ROWS_KEY] = $row[self::COLUMN_ROWS_KEY];

                    if (is_array($values)) {
                        if (array_key_exists(self::TYPE_COLUMNS, $values)) { // columns
                            foreach ($values[self::TYPE_COLUMNS] as $columnName => $columnValues) {
                                foreach ($columnValues as $valueName => $value) { // values of column
                                    $key = sprintf("$columnName%s$valueName", self::V_BAR_KEY);
                                    $rowPoint[$key] = $value;
                                }
                            }
                        } else { // values
                            $rowPoint = array_merge($rowPoint, array_shift($values));
                        }
                    }
                    break;
                case self::TYPE_TOTAL:
                    $result[self::TYPE_TOTAL] = ['_row' => 'Итого:'];

                    $totalPoint = &$result[self::TYPE_TOTAL];

                    if (is_array($values)) {
                        if (array_key_exists(self::TYPE_TOTAL, $values)) { // columns
                            foreach ($values[self::TYPE_TOTAL] as $columnName => $columnValues) {
                                foreach ($columnValues as $valueName => $value) { // values of column
                                    $key = sprintf("$columnName%s$valueName", self::V_BAR_KEY);
                                    $totalPoint[$key] = $value;
                                }
                            }
                        } else { // values
                            $totalPoint = array_merge($totalPoint, $values);
                        }
                    }
                    break;
                case self::TYPE_COLUMNS:
                    $result[self::TYPE_COLUMNS] = $values;
                    break;
            }
        }

        return $result;
    }

    public static function toUpdateRequest(array $array): array
    {
        return array_map(fn ($item) => self::toRequest($item), $array);
    }
}
