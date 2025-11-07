<?php

namespace App\PivotTable\Application\DTO;

class FilterDTO
{
    public function __construct(
        public readonly array $preset,
        public readonly array $data,
    ) {
    }
}
