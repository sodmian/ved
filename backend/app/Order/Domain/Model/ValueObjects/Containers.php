<?php

namespace App\Order\Domain\Model\ValueObjects;

use App\Common\Domain\Exceptions\EntityNotFoundException;
use App\Common\Domain\ValueObjectArray;
use App\Order\Domain\Model\Entities\Container;

class Containers extends ValueObjectArray
{
    public function __construct(array $containers = [])
    {
        foreach ($containers as $container) {
            if (!$container instanceof Container) {
                throw new \InvalidArgumentException('Can\'t init. There is an object in the array that does not belong to the Container class');
            }
        }

        parent::__construct($containers);
    }

    public function add(Container $container): void
    {
        $this->append($container);
    }

    public function append(mixed $value): void
    {
        if (!$value instanceof Container) {
            throw new \InvalidArgumentException('That object does not belong to the Container class');
        }

        parent::append($value);
    }

    public function remove(int $container_id): void
    {
        $ids = array_column((array) $this, 'id');

        if (!in_array($container_id, $ids)) {
            throw new EntityNotFoundException('Not found container_id:'.$container_id);
        }

        $this->offsetUnset(array_search($container_id, $ids));
    }

    public function jsonSerialize(): array
    {
        return (array) $this;
    }
}
