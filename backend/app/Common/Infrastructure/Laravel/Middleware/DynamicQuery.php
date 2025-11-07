<?php

namespace App\Common\Infrastructure\Laravel\Middleware;

use App\PivotTable\Application\Repositories\Services\QueryConditionService;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class DynamicQuery extends QueryConditionService
{
    public const PARAM_KEY = 'dynamic-query';

    public const PARAM_COLUMN_KEY = 'column';

    public const PARAM_TABLE_KEY = 'table';

    public const PARAM_CONDITION_KEY = 'condition';

    public function handle(Request $request, \Closure $next): Response
    {
        if ($request->has(self::PARAM_KEY)) {
            $queryParameters = $this->createQueryParams($request);
            $ids = $this->executeQuery(DB::connection(), $queryParameters);
            $request->query->replace(['ids' => $ids]);
        }

        return $next($request);
    }

    private function createQueryParams(Request $request): array
    {
        $params = json_decode($request->input(self::PARAM_KEY), true);

        return [
            'column' => $params[self::PARAM_COLUMN_KEY] ?? null,
            'table' => $params[self::PARAM_TABLE_KEY] ?? null,
            'condition' => $params[self::PARAM_CONDITION_KEY] ?? [],
        ];
    }

    private function executeQuery(Connection $connection, array $queryParams): array
    {
        ['column' => $column, 'table' => $table, 'condition' => $condition] = $queryParams;

        $query = $connection->table($table)
            ->distinct()
            ->select($column)
            ->where(function (Builder $query) use ($condition) {
                $this->applyConditions($query, $condition);
            });

        return $query->pluck($column)->toArray();
    }

    private function applyConditions(Builder $query, array $conditions): void
    {
        foreach ($conditions as $field => $condition) {
            $this->applyCondition($query, $field, $condition);
        }
    }

    private function applyCondition(Builder $query, string $field, array $condition): void
    {
        $schema = $this->getConditionSchema($condition);
        $method = 'apply'.ucfirst($schema['dataType']).'Condition';

        if (method_exists($this, $method)) {
            $this->$method($query, $field, $condition, $schema);
        } else {
            $this->applyDefaultCondition($query, $field, $condition, $schema);
        }
    }

    private function getConditionSchema(array $condition): array
    {
        return [
            'dataType' => $condition['dataType'] ?? 'default',
            'pattern' => $condition['pattern'] ?? null,
        ];
    }

    private function applyDateCondition(Builder $query, string $field, array $condition, array $schema): void
    {
        foreach ($condition['values'] as $index => $value) {
            $fn = !is_array($value) ? ['year', 'month', 'day'][$index] ?? null : null;
            $conditionColumn = $this->createConditionColumn($field, $schema, $fn);

            if (!is_array($value)) {
                $query->whereRaw(is_null($value) ? "$conditionColumn IS NULL" : "$conditionColumn = ?", [$value]);
            } else {
                $query->whereBetween(DB::raw($conditionColumn), $value);
            }
        }
    }

    private function applyDefaultCondition(Builder $query, string $field, array $condition, array $schema): void
    {
        $conditionColumn = DB::raw($this->createConditionColumn($field, $schema, null));
        $valuesWithoutNullable = array_filter($condition['values'], fn ($value) => !is_null($value));

        if (count($valuesWithoutNullable) < count($condition['values'])) {
            $query->where(function ($query) use ($conditionColumn, $valuesWithoutNullable) {
                $query->whereNull($conditionColumn)
                    ->orWhereIn($conditionColumn, $valuesWithoutNullable);
            });
        } else {
            $operator = $condition['operator'] ?? null;

            if ($operator) {
                foreach ($valuesWithoutNullable as $value) {
                    $query->where($conditionColumn, $operator, $value);
                }
            } else {
                $query->whereIn($conditionColumn, $valuesWithoutNullable);
            }
        }
    }
}
