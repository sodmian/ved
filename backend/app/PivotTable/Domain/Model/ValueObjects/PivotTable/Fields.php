<?php

namespace App\PivotTable\Domain\Model\ValueObjects\PivotTable;

use App\Common\Domain\ValueObjectArray;

abstract class Fields extends ValueObjectArray
{
    public const SORT_ASC = 1;

    public const SORT_DESC = 2;

    protected ?array $titles = [];

    protected array $values = [];

    protected int $sort = Fields::SORT_ASC;

    public function get(): array
    {
        return $this->values;
    }

    public function set($values, $titles = null): void
    {
        if (!is_array($values)) {
            $values = [$values];
        }

        if (is_null($titles)) {
            $titles = $values;
        }

        if (!is_array($titles)) {
            $titles = [$titles];
        }

        $this->values = $values;
        $this->titles = $titles;
    }

    public function getTitles(): ?array
    {
        return $this->titles;
    }

    public function setTitles($titles = null): void
    {
        if (is_null($titles)) {
            $titles = $this->values;
        }

        if (!is_array($titles)) {
            $titles = [$titles];
        }

        $this->titles = $titles;
    }

    public function getSort(): int
    {
        return $this->sort;
    }

    public function setSort($sortBy): void
    {
        $this->sort = $sortBy;
    }

    public function jsonSerialize(): array
    {
        return [
            'titles' => $this->titles,
            'values' => $this->values,
            'sort' => $this->sort,
        ];
    }
}
