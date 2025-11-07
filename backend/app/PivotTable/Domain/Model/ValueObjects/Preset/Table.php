<?php

namespace App\PivotTable\Domain\Model\ValueObjects\Preset;

use App\Common\Domain\Exceptions\RequiredException;
use App\Common\Domain\ValueObject;

final class Table extends ValueObject
{
    private string $table;

    public function __construct(?string $table)
    {
        if (!$table) {
            throw new RequiredException('table');
        }

        $this->table = $table;
    }

    public function __toString(): string
    {
        return $this->table;
    }

    public function jsonSerialize(): string
    {
        return $this->table;
    }
}
