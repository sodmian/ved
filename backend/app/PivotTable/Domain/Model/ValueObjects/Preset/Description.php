<?php

namespace App\PivotTable\Domain\Model\ValueObjects\Preset;

use App\Common\Domain\Exceptions\RequiredException;
use App\Common\Domain\ValueObject;

final class Description extends ValueObject
{
    private string $description;

    public function __construct(?string $description)
    {
        if (!$description) {
            throw new RequiredException('description');
        }

        $this->description = $description;
    }

    public function __toString(): string
    {
        return $this->description;
    }

    public function jsonSerialize(): string
    {
        return $this->description;
    }
}
