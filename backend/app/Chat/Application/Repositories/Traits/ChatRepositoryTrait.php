<?php

namespace App\Chat\Application\Repositories\Traits;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

trait ChatRepositoryTrait
{
    public array $roomNamePrefix = [
        'car-pickup' => 'А_РФ_',
        'customs' => 'TO_',
        'order' => '',
    ];

    /** Получает название комнаты чата на основе названия связываемой сущности */
    public function getRoomNameBasedOnEntityName(string $alias = 'name'): Expression
    {
        return DB::raw("
            CASE
                WHEN 'car-pickup' = chat_rooms.entity_name THEN (
                    SELECT CONCAT('{$this->roomNamePrefix['car-pickup']}', spec_name)
                    FROM view_carpickup WHERE route_id = chat_rooms.entity_id
                )
                WHEN 'customs' = chat_rooms.entity_name THEN (
                    SELECT CONCAT('{$this->roomNamePrefix['customs']}', spec_name)
                    FROM view_custom WHERE custom_id = chat_rooms.entity_id
                )
                WHEN 'order' = chat_rooms.entity_name THEN (
                    SELECT spec_name FROM view_specs WHERE spec_id = chat_rooms.entity_id
                )
            ELSE '_'
            END AS $alias
        ");
    }
}
