<?php

declare(strict_types=1);

namespace App\Chat\Application\DTO;

class ChatMessageDTO
{
    public function __construct(
        public readonly string $message,
        public ?int $roomId = null,
        public readonly ?string $entityName = null,
        public readonly ?int $entityId = null,
    ) {
    }
}
