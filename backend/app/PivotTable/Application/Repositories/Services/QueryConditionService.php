<?php

namespace App\PivotTable\Application\Repositories\Services;

use Illuminate\Support\Facades\DB;

class QueryConditionService
{
    public static function add(
        QueryCreationService $service,
        array $data,
        array $schema
    ): void {
        if (isset($data['condition']) && is_array($data['condition'])) {
            foreach ($data['condition'] as $condition) {
                if (isset($condition['value'])) {
                    ['column' => $column] = $data;
                    $columnWithAs = !empty($service->as) ? "$service->as.$column" : $column;
                    $conditionColumn = self::createConditionColumn($columnWithAs, $schema[$column], $condition['fn'] ?? null);

                    if (is_array($condition['value'])) {
                        [$from, $to] = $condition['value'];
                        $service->builder->whereBetween(DB::raw($conditionColumn), [$from, $to]);
                    } else {
                        $service->builder->whereRaw("$conditionColumn = ?", [$condition['value']]);
                    }
                }
            }
        }
    }

    protected static function createConditionColumn(string $column, array $schemaOfColumn, ?string $fn): string
    {
        switch ($schemaOfColumn['dataType']) {
            case 'date':
            case 'datetime':
                return is_null($fn) ? "DATE($column)" : "CAST($fn($column) AS CHAR(4))";
            case 'json':
                $format = "JSON_VALUE($column, '$.%s')";
                $values = str_replace('%', '', $schemaOfColumn['pattern']['key']);

                return sprintf($format, $values);
            default:
                return $column;
        }
    }
}
