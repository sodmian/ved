<?php

declare(strict_types=1);

namespace App\Chat\Application\Exceptions;

class EntityNotFoundException extends \Exception
{
    public function __construct(string $entityName, int $entityId)
    {
        parent::__construct("Entity $entityName with ID: $entityId not found", 404);
    }
}
