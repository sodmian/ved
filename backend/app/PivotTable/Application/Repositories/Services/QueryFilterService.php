<?php

namespace App\PivotTable\Application\Repositories\Services;

use Illuminate\Support\Facades\DB;

final class QueryFilterService extends QueryConditionService
{
    public static function add(QueryCreationService $service, array $data, array $schema): void
    {
        if (isset($data['condition']) && is_array($data['condition'])) {
            ['column' => $column] = $data;
            $columnWithAs = !empty($service->as) ? "$service->as.$column" : $column;
            $conditionColumn = DB::raw(
                self::createConditionColumn($columnWithAs, $schema[$column], $data['condition']['fn'] ?? null)
            );

            $in = [];
            foreach ($data['condition'] as $condition) {
                if (isset($condition['value'])) {
                    if (is_array($condition['value'])) {
                        [$from, $to] = $condition['value'];
                        $service->builder->whereBetween($conditionColumn, [$from, $to]);
                    } else {
                        $in[] = $condition['value'];
                    }
                }
            }

            $in && $service->builder->whereIn($conditionColumn, $in);
        }
    }
}
