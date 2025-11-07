<?php

namespace App\PivotTable\Domain\Exceptions;

final class CannotFormatDataException extends \DomainException
{
    public function __construct(string|int $value)
    {
        parent::__construct(is_string($value) ? sprintf('Cannot format data as: %d', $value) : $value);
    }
}
