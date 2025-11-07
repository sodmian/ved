<?php

namespace App\Route\Application\Repositories;

use App\Route\Domain\Repositories\RouteRepositoryInterface;
use Illuminate\Support\Facades\DB;

class RouteRepository implements RouteRepositoryInterface
{
    public function findAllStatuses(): array
    {
        return DB::table('veda_spr')
            ->selectRaw("JSON_OBJECT('key', f_num, 'value', f_name) as json")
            ->where(['f_type' => 43, 'f_isuse' => 1])
            ->orderBy('f_name')
            ->get()
            ->map(fn ($item) => json_decode($item->json, true))
            ->toArray();
    }

    public function findAllTypes(): array
    {
        return DB::table('veda_spr')
            ->selectRaw("JSON_OBJECT('key', f_num, 'value', f_name) as json")
            ->where(['f_type' => 42, 'f_isuse' => 1])
            ->orderBy('f_name')
            ->get()
            ->map(fn ($item) => json_decode($item->json, true))
            ->toArray();
    }
}
