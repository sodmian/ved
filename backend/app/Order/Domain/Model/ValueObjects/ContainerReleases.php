<?php

namespace App\Order\Domain\Model\ValueObjects;

use App\Common\Domain\Exceptions\EntityNotFoundException;
use App\Common\Domain\ValueObjectArray;
use App\Order\Domain\Model\Entities\ContainerRelease;

class ContainerReleases extends ValueObjectArray
{
    public function __construct(array $releases = [])
    {
        foreach ($releases as $release) {
            if (!$release instanceof ContainerRelease) {
                throw new \InvalidArgumentException('Can\'t init. There is an object in the array that does not belong to the ContainerRelease class');
            }
        }

        parent::__construct($releases);
    }

    public function add(ContainerRelease $release): void
    {
        $this->append($release);
    }

    public function remove(int $release_id): void
    {
        $ids = array_column((array) $this, 'id');

        if (!in_array($release_id, $ids)) {
            throw new EntityNotFoundException('Not found release_id:'.$release_id);
        }

        $this->offsetUnset(array_search($release_id, $ids));
    }

    public function jsonSerialize(): array
    {
        return (array) $this;
    }
}
