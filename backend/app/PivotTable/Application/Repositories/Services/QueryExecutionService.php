<?php

namespace App\PivotTable\Application\Repositories\Services;

final class QueryExecutionService
{
    public static function execute(QueryCreationService $service): array
    {
        return $service->builder->get()->toArray();
    }
}
