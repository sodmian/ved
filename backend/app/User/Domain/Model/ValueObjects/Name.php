<?php

declare(strict_types=1);

namespace App\User\Domain\Model\ValueObjects;

use App\Common\Domain\Exceptions\RequiredException;
use App\Common\Domain\ValueObject;

final class Name extends ValueObject
{
    private string $name;

    public function __construct(?string $name)
    {
        if (!$name) {
            throw new RequiredException('name');
        }

        $this->name = $name;
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function jsonSerialize(): string
    {
        return $this->name;
    }
}
