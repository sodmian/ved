<?php

namespace App\PivotTable\Domain\Exceptions;

final class CannotDataValueException extends \DomainException
{
    public function __construct(array $row)
    {
        parent::__construct(sprintf('Cannot find ["_val"] of: %s', print_r($row)));
    }
}
