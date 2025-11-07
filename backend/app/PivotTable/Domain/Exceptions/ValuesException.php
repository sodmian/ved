<?php

namespace App\PivotTable\Domain\Exceptions;

final class ValuesException extends \DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }
}
