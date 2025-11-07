<?php

namespace App\Order\Domain\Model\Entities;

use App\Common\Domain\Entity;

final class InvoiceTransaction extends Entity
{
    public function __construct(
        public readonly int $id,
        public float|string $sum,
        public float|string $calc_sum,
        public float|string $rate,
        public readonly ?string $date,
        public readonly ?string $currency,
    ) {
        $this->sum = number_format(ceil($sum * 100) / 100, 2, '.', '');
        $this->calc_sum = number_format(ceil($calc_sum * 100) / 100, 2, '.', '');
        $this->rate = number_format(ceil($rate * 100) / 100, 2, '.', '');
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sum' => $this->sum,
            'calc_sum' => $this->calc_sum,
            'rate' => $this->rate,
            'date' => $this->date,
            'currency' => $this->currency,
        ];
    }
}
