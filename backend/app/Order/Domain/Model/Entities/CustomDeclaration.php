<?php

namespace App\Order\Domain\Model\Entities;

use App\Common\Domain\Entity;

final class CustomDeclaration extends Entity
{
    public function __construct(
        public readonly ?int $id = null,
        public readonly ?string $status = null,
        public readonly ?string $send_date = null,
        public readonly ?string $realise_date = null,
        public readonly ?string $date_comment = null
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'send_date' => $this->send_date,
            'realise_date' => $this->realise_date,
            'date_comment' => $this->date_comment,
        ];
    }
}
