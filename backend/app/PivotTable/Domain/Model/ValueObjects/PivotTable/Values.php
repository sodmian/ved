<?php

namespace App\PivotTable\Domain\Model\ValueObjects\PivotTable;

use App\Common\Domain\ValueObjectArray;
use App\PivotTable\Domain\Exceptions\ValuesException;

final class Values extends ValueObjectArray
{
    public const PIVOT_VALUE_SUM = 1;

    public const PIVOT_VALUE_COUNT = 2;

    public const PIVOT_UNIQUE_VALUE_COUNT = 3;

    public const DISPLAY_AS_VALUE = 0;

    public const DISPLAY_AS_PERCENTAGE_DEEPEST_LEVEL = 100;

    public const DISPLAY_AS_PERCENTAGE_COL = 1;

    public const DISPLAY_AS_VALUE_AND_PERCENTAGE_COL = 2;

    public const DISPLAY_AS_PERCENTAGE_ROW = 3;

    public const DISPLAY_AS_VALUE_AND_PERCENTAGE_ROW = 4;

    public const DISPLAY_AS_VALUE_AND_PERCENTAGE_DEEPEST_LEVEL = 5;

    private array $values = [];

    private array $functions = [Values::PIVOT_UNIQUE_VALUE_COUNT];

    private int $display = Values::DISPLAY_AS_VALUE;

    public function get(): array
    {
        return $this->values;
    }

    public function set(
        $values,
        $functions = Values::PIVOT_UNIQUE_VALUE_COUNT,
        $display = Values::DISPLAY_AS_VALUE
    ): void {
        if (!is_array($values)) {
            $values = [$values];
        }

        if (!is_array($functions)) {
            $functions = [$functions];
        }

        if (count($functions) < count($values)) {
            if (1 == count($functions)) {
                $fn = $functions[0];
                $functions = array_fill(0, count($values), $fn);
            } else {
                throw new ValuesException('Value Fields and Function Count do not match');
            }
        }

        $this->values = $values;
        $this->functions = $functions;
        $this->setDisplayAs($display);
    }

    public function getDisplay(): int
    {
        return $this->display;
    }

    private function setDisplayAs($display = Values::DISPLAY_AS_VALUE): void
    {
        $this->display = $display;
    }

    public function getFunctions(): array
    {
        return $this->functions;
    }

    public function setFunctions($functions = Values::PIVOT_UNIQUE_VALUE_COUNT): void
    {
        if (!is_array($functions)) {
            $functions = [$functions];
        }

        $this->functions = $functions;
    }

    public function jsonSerialize(): array
    {
        return [
            'values' => $this->values,
            'functions' => $this->functions,
            'display' => $this->display,
        ];
    }
}
