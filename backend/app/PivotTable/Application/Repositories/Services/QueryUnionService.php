<?php

namespace App\PivotTable\Application\Repositories\Services;

use Illuminate\Database\Query\Builder;

final class QueryUnionService
{
    public static function add(QueryCreationService $service, Builder $query): void
    {
        $service->builder->union($query);
    }
}
