<?php

namespace App\PivotTable\Application\Repositories\Services;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

final class PivotTableQueryService
{
    public const COLUMN_TYPES_KEY = '_type';

    public const COLUMN_ROWS_KEY = '_row';

    public const COLUMN_VALUES_KEY = '_values';

    public const TYPE_ROW = 'row';

    public const TYPE_COLUMNS = 'columns';

    public const TYPE_TOTAL = 'total';

    public function createQuery(Connection $connection, QueryDataCollectionService $service): QueryCreationService
    {
        return $this->collectQuery($connection, $service);
    }

    private function collectQuery(
        Connection $connection,
        QueryDataCollectionService $service
    ): QueryCreationService {
        $data = $service->collect();

        $services = $this->createQueryServices($connection, $data['table']);
        $service = $services[self::TYPE_ROW];

        $this->addCommonSelectionStatements($services);
        $this->createRowQuery($service, $data);
        $this->createTotalQuery($connection, $services[self::TYPE_TOTAL], $data);
        $this->createColumnsQuery($services[self::TYPE_COLUMNS], $data);
        $this->addUnionQuery($connection, $services, $service, $data);
        $this->group($service, $data);

        return $service;
    }

    /** @return QueryCreationService[] */
    private function createQueryServices(Connection $connection, string $table): array
    {
        return [
            self::TYPE_ROW => new QueryCreationService($connection, $table, self::TYPE_ROW),
            self::TYPE_TOTAL => new QueryCreationService($connection, $table),
            self::TYPE_COLUMNS => new QueryCreationService($connection, $table),
        ];
    }

    /** @param  QueryCreationService[]  $services */
    private function addCommonSelectionStatements(array $services): void
    {
        foreach ($services as $type => $service) {
            $expression = sprintf("'$type' AS %s", self::COLUMN_TYPES_KEY);
            $service->addSelectionStatementRaw($expression);

            if (self::TYPE_ROW !== $type) {
                $expression = sprintf('NULL AS %s', self::COLUMN_ROWS_KEY);
                $service->addSelectionStatementRaw($expression);
            }
        }
    }

    private function createRowQuery(QueryCreationService $service, array $data): void
    {
        $schema = $data['schema'];

        $columnRowsKey = self::COLUMN_ROWS_KEY;
        $format = "%s AS $columnRowsKey";

        if ($data['rows']['item']) {
            $service->addSelectionStatement($format, $data['rows']['item'], $schema);
        } else {
            $expression = sprintf('NULL AS %s', $columnRowsKey);
            $service->addSelectionStatementRaw($expression);
        }

        if (!$data['columns']['item']) {
            $columnValuesKey = self::COLUMN_VALUES_KEY;
            $format = "CONCAT('[', %s, ']') AS $columnValuesKey";
            $service->addSelectionStatementAsJsonObject($format, $data['values'], $schema);
        }

        $this->addConditions($service, $data);
    }

    private function createTotalQuery(Connection $connection, QueryCreationService $service, array $data): void
    {
        $column = $data['columns']['item'];

        if ($column) {
            $subService = (function () use ($connection, $data): QueryCreationService {
                $column = $data['columns']['item'];
                $filters = $data['filters'];
                $schema = $data['schema'];

                $source[] = $column;
                $filters && ($source = array_merge($source, $filters));

                $source = array_unique($source, SORT_REGULAR);

                $service = new QueryCreationService($connection, $data['table'], self::TYPE_TOTAL);

                $columnValuesKey = self::COLUMN_VALUES_KEY;

                if ($column) {
                    $preparedColumn = QuerySelectionStatementService::createSelectionStatement(
                        $service,
                        $column,
                        $schema
                    );
                    $json = QuerySelectionStatementService::createSelectionStatementAsJsonObject(
                        $data['values'],
                        $schema
                    );
                    $columnList = implode(', ', array_unique(array_map(
                        fn ($item) => $item['column'],
                        $source
                    )));

                    $service->addGroup($column, $schema);

                    $expression = "CONCAT(JSON_QUOTE($preparedColumn), ':', $json) AS $columnValuesKey, $columnList";
                    $service->addSelectionStatementRaw($expression);
                } else {
                    $format = "%s AS $columnValuesKey";
                    $service->addSelectionStatementAsJsonObject($format, $data['values'], $schema);
                }

                $this->addConditions($service, $data);

                return $service;
            })();

            $subtable = $subService->as;
            $format = "CONCAT('{', JSON_QUOTE('%s'), ': {', GROUP_CONCAT(DISTINCT $subtable.%2\$s), '}}') AS %2\$s";
            $expression = sprintf($format, self::TYPE_TOTAL, self::COLUMN_VALUES_KEY);
            $service->addSelectionStatementRaw($expression);

            $service->builder->fromSub($subService->builder, $subtable);
        } else {
            $columnValuesKey = self::COLUMN_VALUES_KEY;
            $format = "%s AS $columnValuesKey";
            $service->addSelectionStatementAsJsonObject($format, $data['values'], $data['schema']);

            $this->addConditions($service, $data);
        }
    }

    private function createColumnsQuery(QueryCreationService $service, array $data): void
    {
        $column = $data['columns']['item'];
        $schema = $data['schema'];

        if ($column) {
            $columnValuesKey = self::COLUMN_VALUES_KEY;
            $format = "CONCAT('[', GROUP_CONCAT(DISTINCT JSON_QUOTE(%s)), ']') AS $columnValuesKey";
            $service->addSelectionStatement($format, $column, $schema);

            foreach ($data['filters'] as $item) {
                if ($item['column'] == $column['column']) {
                    $service->addConditionFromFilter($item, $schema);
                }
            }
        }
    }

    private function combineWith(Connection $connection, QueryCreationService $service, array $data): void
    {
        $subService = new QueryCreationService($connection, $data['table'], self::TYPE_COLUMNS);

        $query = (function () use ($subService, $data): Builder {
            $rows = $data['rows']['list'];
            $row = $data['rows']['item'];
            $column = $data['columns']['item'];
            $values = $data['values'];
            $filters = $data['filters'];
            $schema = $data['schema'];

            $source[] = $column;
            $rows && ($source = array_merge($source, $rows));
            $filters && ($source = array_merge($source, $filters));

            $source = array_unique($source, SORT_REGULAR);

            $preparedColumn = QuerySelectionStatementService::createSelectionStatement(
                $subService,
                $column,
                $schema
            );
            $json = QuerySelectionStatementService::createSelectionStatementAsJsonObject($values, $schema);
            $columnValuesKey = self::COLUMN_VALUES_KEY;
            $columnList = implode(', ', array_unique(array_map(
                fn ($item) => $item['column'],
                $source
            )));

            $expression = "CONCAT(JSON_QUOTE($preparedColumn), ':', $json) AS $columnValuesKey, $columnList";
            $subService->addSelectionStatementRaw($expression);

            $this->addConditions($subService, $data);

            $groupSource = [...array_filter($rows, fn ($item) => isset($item['condition'])), $row, $column];
            foreach ($groupSource as $item) {
                $item && $subService->addGroup($item, $schema);
            }

            return $subService->builder;
        })();

        $subtable = $subService->as;

        $first = function ($join) use ($subtable, $service, $data): void {
            $row = $data['rows']['item'];
            $column = $data['columns']['item'];
            $table = $service->as;

            if ($row) {
                $key = $row['column'];
                $join->on("$table.$key", '<=>', "$subtable.$key");
            }

            $key = $column['column'];
            $join->on("$table.$key", '<=>', "$subtable.$key");
        };

        $format = "CONCAT('{', JSON_QUOTE('%s'), ': {', GROUP_CONCAT(DISTINCT $subtable.%2\$s), '}}') AS %2\$s";
        $expression = sprintf($format, self::TYPE_COLUMNS, self::COLUMN_VALUES_KEY);
        $service->addSelectionStatementRaw($expression);

        $service->builder->leftJoinSub($query, $subtable, $first);
    }

    private function addConditions(QueryCreationService $service, array $data): void
    {
        foreach ($data['rows']['list'] as $item) {
            $service->addCondition($item, $data['schema']);
        }

        foreach ($data['filters'] as $item) {
            $service->addConditionFromFilter($item, $data['schema']);
        }
    }

    /** @param  QueryCreationService[]  $services */
    private function addUnionQuery(
        Connection $connection,
        array $services,
        QueryCreationService $service,
        array $data
    ): void {
        $rows = $data['rows']['list'];
        $column = $data['columns']['item'];

        if ($column) {
            $this->combineWith($connection, $service, $data);
            $service->addUnion($services[self::TYPE_COLUMNS]->builder);
        }

        $rows && $service->addUnion($services[self::TYPE_TOTAL]->builder);
    }

    private function group(QueryCreationService $service, array $data): void
    {
        $row = $data['rows']['item'];
        $row && $service->addGroup($row, $data['schema']);
    }
}
