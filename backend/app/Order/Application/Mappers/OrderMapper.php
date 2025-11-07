<?php

namespace App\Order\Application\Mappers;

use App\Order\Domain\Services\OrderService;

class OrderMapper
{
    public static function toRequest(array|object $data): array
    {
        if (is_array($data)) {
            return array_map(fn ($v) => OrderService::create($v)->toArray(), $data);
        } else {
            return OrderService::create($data)->toArray();
        }
    }
}
