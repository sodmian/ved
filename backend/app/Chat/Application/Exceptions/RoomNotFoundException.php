<?php

declare(strict_types=1);

namespace App\Chat\Application\Exceptions;

class RoomNotFoundException extends \Exception
{
    public function __construct(int $roomId)
    {
        parent::__construct("Room with ID:$roomId not found", 404);
    }
}
