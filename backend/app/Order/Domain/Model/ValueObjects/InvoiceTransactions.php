<?php

namespace App\Order\Domain\Model\ValueObjects;

use App\Common\Domain\Exceptions\EntityNotFoundException;
use App\Common\Domain\ValueObjectArray;
use App\Order\Domain\Model\Entities\InvoiceTransaction;

class InvoiceTransactions extends ValueObjectArray
{
    public function __construct(array $transactions = [])
    {
        foreach ($transactions as $transaction) {
            if (!$transaction instanceof InvoiceTransaction) {
                throw new \InvalidArgumentException('Can\'t init. There is an object in the array that does not belong to the InvoiceTransaction class');
            }
        }

        parent::__construct($transactions);
    }

    public function add(InvoiceTransaction $transaction): void
    {
        $this->append($transaction);
    }

    public function append(mixed $value): void
    {
        if (!$value instanceof InvoiceTransaction) {
            throw new \InvalidArgumentException('That object does not belong to the InvoiceTransaction class');
        }

        parent::append($value);
    }

    public function remove(int $transaction_id): void
    {
        $ids = array_column((array) $this, 'id');

        if (!in_array($transaction_id, $ids)) {
            throw new EntityNotFoundException('Not found transaction_id:'.$transaction_id);
        }

        $this->offsetUnset(array_search($transaction_id, $ids));
    }

    public function jsonSerialize(): array
    {
        return (array) $this;
    }
}
