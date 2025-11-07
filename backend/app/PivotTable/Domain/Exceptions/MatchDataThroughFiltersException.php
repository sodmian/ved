<?php

namespace App\PivotTable\Domain\Exceptions;

final class MatchDataThroughFiltersException extends \DomainException
{
    public function __construct(string $message)
    {
        parent::__construct($message);
    }
}
