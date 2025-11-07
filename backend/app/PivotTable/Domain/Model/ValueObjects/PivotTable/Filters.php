<?php

namespace App\PivotTable\Domain\Model\ValueObjects\PivotTable;

use App\Common\Domain\ValueObjectArray;

final class Filters extends ValueObjectArray
{
    public const COMPARE_EQUAL = 1;

    public const COMPARE_NOT_EQUAL = 2;

    public const FILTER_MATCH_ALL = 0;

    public const FILTER_MATCH_ANY = 1;

    public const FILTER_MATCH_NONE = 2;

    public const FILTER_PIVOT = 0;

    public const FILTER_USER_DEFINED = 1;

    private array $values = [];

    public function get(): array
    {
        return $this->values;
    }

    public function add(
        $column,
        $value,
        $compare = Filters::COMPARE_EQUAL,
        $match = Filters::FILTER_MATCH_ALL
    ): void {
        $filter = [];
        $filter['type'] = Filters::FILTER_PIVOT;
        $filter['column'] = $column;
        $filter['value'] = $value;
        $filter['compare'] = $compare;
        $filter['match'] = $match;

        $this->values[] = $filter;
    }

    public function addCustom($filterFn, $extraParams = null): void
    {
        $filter = [];
        $filter['type'] = Filters::FILTER_USER_DEFINED;
        $filter['function'] = $filterFn;
        $filter['extra_params'] = $extraParams;

        $this->values[] = $filter;
    }

    public function jsonSerialize(): array
    {
        return [
            'values' => $this->values,
        ];
    }
}
