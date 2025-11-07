<?php

namespace App\PivotTable\Domain\Exceptions;

final class NotYetImplementedException extends \DomainException
{
    public function __construct(string $value)
    {
        parent::__construct(sprintf('%s not implemented yet', $value));
    }
}
