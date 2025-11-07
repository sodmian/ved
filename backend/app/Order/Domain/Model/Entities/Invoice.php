<?php

namespace App\Order\Domain\Model\Entities;

use App\Common\Domain\Entity;
use App\Order\Domain\Model\ValueObjects\InvoiceTransactions;

final class Invoice extends Entity
{
    public readonly bool $is_done;

    public function __construct(
        public readonly int $id,
        public readonly string $num,
        public readonly int $invoice_id,
        public float|string $sum_plan,
        public float|string $sum_plan_with_transfer_rate,
        public float|string $sum_fact,
        public readonly ?string $comment,
        public readonly ?string $currency,
        public readonly InvoiceTransactions $invoiceTransactions,
    ) {
        $this->sum_plan_with_transfer_rate = ceil($this->sum_plan_with_transfer_rate * 100) / 100;
        $this->sum_plan = ceil($this->sum_plan * 100) / 100;
        $this->is_done = $this->sum_plan <= $this->sum_fact;

        $this->sum_plan = number_format($this->sum_plan, 2, '.', '');
        $this->sum_fact = number_format($this->sum_fact, 2, '.', '');
        $this->sum_plan_with_transfer_rate = number_format($this->sum_plan_with_transfer_rate, 2, '.', '');
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'num' => $this->num,
            'invoice_id' => $this->invoice_id,
            'sum_plan' => $this->sum_plan,
            'sum_plan_with_transfer_rate' => $this->sum_plan_with_transfer_rate,
            'sum_fact' => $this->sum_fact,
            'comment' => $this->comment,
            'is_done' => $this->is_done,
            'currency' => $this->currency,
            'transactions' => $this->invoiceTransactions,
        ];
    }
}
