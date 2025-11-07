<?php

namespace App\PivotTable\Application\DTO;

class PivotTableDTO
{
    public function __construct(
        public readonly array $preset,
        public readonly ?array $selected,
    ) {
    }
}
