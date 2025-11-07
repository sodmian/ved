<?php

namespace App\User\Application\Mappers;

class PresetMapper
{
    public static function toRequest(array $data): array
    {
        return array_map(function ($item) {
            $item->value = json_decode($item->value, true);

            return $item;
        }, $data);
    }
}
