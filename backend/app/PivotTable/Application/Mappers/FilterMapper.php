<?php

namespace App\PivotTable\Application\Mappers;

use App\PivotTable\Application\DTO\FilterDTO;
use Illuminate\Http\Request;

class FilterMapper
{
    public static function fromRequest(Request $request): FilterDTO
    {
        return new FilterDTO(
            preset: $request->get('preset'),
            data: $request->get('data'),
        );
    }

    public static function toRequest(array $array): array
    {
        $result = [];

        foreach (json_decode(json_encode(reset($array)), true) as $key => $item) {
            $result[$key] = json_decode($item, true);
        }

        return $result;
    }
}
