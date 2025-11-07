<?php

namespace App\Order\Domain\Model\Entities;

use App\Common\Domain\Entity;

final class Container extends Entity
{
    public function __construct(
        public readonly int $id,
        public readonly string $num
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'num' => $this->num,
        ];
    }
}
