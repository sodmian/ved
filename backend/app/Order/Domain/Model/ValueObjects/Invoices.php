<?php

namespace App\Order\Domain\Model\ValueObjects;

use App\Common\Domain\Exceptions\EntityNotFoundException;
use App\Common\Domain\ValueObjectArray;
use App\Order\Domain\Model\Entities\Invoice;

class Invoices extends ValueObjectArray
{
    public function __construct(array $invoices = [])
    {
        foreach ($invoices as $invoice) {
            if (!$invoice instanceof Invoice) {
                throw new \InvalidArgumentException('Can\'t init. There is an object in the array that does not belong to the Invoice class');
            }
        }

        parent::__construct($invoices);
    }

    public function add(Invoice $invoice): void
    {
        $this->append($invoice);
    }

    public function append(mixed $value): void
    {
        if (!$value instanceof Invoice) {
            throw new \InvalidArgumentException('That object does not belong to the Invoice class');
        }

        parent::append($value);
    }

    public function remove(int $invoice_id): void
    {
        $ids = array_column((array) $this, 'id');

        if (!in_array($invoice_id, $ids)) {
            throw new EntityNotFoundException('Not found invoice_id:'.$invoice_id);
        }

        $this->offsetUnset(array_search($invoice_id, $ids));
    }

    public function jsonSerialize(): array
    {
        return (array) $this;
    }
}
