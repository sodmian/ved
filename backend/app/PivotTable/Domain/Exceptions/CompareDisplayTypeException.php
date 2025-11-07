<?php

namespace App\PivotTable\Domain\Exceptions;

final class CompareDisplayTypeException extends \DomainException
{
    public function __construct(int $value)
    {
        parent::__construct(sprintf('Method "getValueFromFormat" not programmed to compare display type: %d', $value));
    }
}
