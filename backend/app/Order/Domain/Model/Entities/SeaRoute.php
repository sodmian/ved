<?php

namespace App\Order\Domain\Model\Entities;

use App\Common\Domain\Entity;

final class SeaRoute extends Entity
{
    // TODO: добавить id
    public function __construct(
        public ?string $num = null,
        public readonly ?string $consignment = null,
        public readonly ?string $begin_date = null,
        public readonly ?string $end_date = null,
    ) {
        $this->num = $this->getCorrectedSeaRoute($this->num);
    }

    private function getCorrectedSeaRoute(?string $num = null): string
    {
        // Убираем пустоты и лишние пробелы из морской линии (морского пути)
        $num = str_replace('/-/', '', $num);
        $num = trim($num, '/');
        $num = explode('/', $num);
        $num = array_map(fn ($sR) => trim($sR), $num);

        return implode('/', $num);
    }

    public function toArray(): array
    {
        return [
            'num' => $this->num,
            'consignment' => $this->consignment,
            'begin_date' => $this->begin_date,
            'end_date' => $this->end_date,
        ];
    }
}
