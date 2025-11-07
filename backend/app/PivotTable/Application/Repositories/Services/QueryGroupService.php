<?php

namespace App\PivotTable\Application\Repositories\Services;

final class QueryGroupService
{
    public static function add(QueryCreationService $service, array $data, array $schema): void
    {
        $service->builder->groupByRaw(self::createGroupSql($service, $data, $schema));
    }

    private static function createGroupSql(QueryCreationService $service, array $data, array $schema): string
    {
        ['column' => $column] = $data;
        $columnWithAs = !empty($service->as) ? "$service->as.$column" : $column;

        switch ($schema[$column]['dataType']) {
            case 'date':
            case 'datetime':
                $fn = $data['fn'] ?? 'year';

                return "$fn($columnWithAs)";
            default:
                return $columnWithAs;
        }
    }
}
