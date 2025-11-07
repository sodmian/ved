<?php

namespace App\PivotTable\Application\Repositories\Services;

final class QuerySelectionStatementService
{
    public static function add(
        QueryCreationService $service,
        string $format,
        array $data,
        array $schema,
    ) {
        $values = self::createSelectionStatement($service, $data, $schema);
        $service->builder->selectRaw(sprintf($format, $values));
    }

    public static function addRaw(QueryCreationService $service, string $expression): void
    {
        $service->builder->selectRaw($expression);
    }

    public static function addSub(QueryCreationService $service, QueryCreationService $subService, string $as): void
    {
        $service->builder->selectSub($subService->builder, $as);
    }

    public static function addASJsonObject(QueryCreationService $service, string $format, array $data, array $schema): void
    {
        $values = self::createSelectionStatementAsJsonObject($data, $schema);
        $service->builder->selectRaw(sprintf($format, $values));
    }

    public static function createSelectionStatement(
        QueryCreationService $service,
        array $data,
        array $schema
    ): string {
        ['column' => $column] = $data;
        $columnWithAs = !empty($service->as) ? "$service->as.$column" : $column;

        switch ($schema[$column]['dataType']) {
            case 'date':
            case 'datetime':
                $fn = $data['fn'] ?? 'year';

                return "CAST($fn($columnWithAs) AS CHAR(4))";
            case 'json':
                ['key' => $key, 'value' => $value] = $schema[$column]['pattern'];
                $format = "JSON_OBJECT('key', %s, 'value', %s)";
                $values = [
                    self::createJsonValueFromPattern($columnWithAs, $key),
                    self::createJsonValueFromPattern($columnWithAs, $value),
                ];

                return sprintf($format, ...$values);
            default:
                return "$columnWithAs";
        }
    }

    public static function createSelectionStatementAsJsonObject(array $data, array $schema): string
    {
        if ($data) {
            $array = array_map(function ($value) use ($schema) {
                $column = $value['column'];
                $fn = mb_strtoupper($schema[$column]['function']);
                $distinct = mb_strtoupper('true' == $schema[$column]['distinct'] ? 'distinct' : '');
                $format = "'%1\$s', CAST($fn($distinct %1\$s) AS FLOAT)";

                return sprintf($format, $column);
            }, $data);

            return sprintf('JSON_OBJECT(%s)', implode(', ', $array));
        }

        return 'NULL';
    }

    private static function createJsonValueFromPattern(string $column, string $subject): string
    {
        $map = function ($value) use ($column) {
            if (preg_match('/%[^%]+%/u', $value)) {
                $format = "JSON_VALUE($column, '$.%s')";
                $values = str_replace('%', '', $value);

                return sprintf($format, $values);
            }

            return "'$value'";
        };

        $source = preg_split('/(%[^%]+%|\s|\p{P})/u', $subject, -1, PREG_SPLIT_DELIM_CAPTURE);
        $array = array_map($map, array_filter($source));

        return sprintf('CONCAT(%s)', implode(', ', $array));
    }
}
