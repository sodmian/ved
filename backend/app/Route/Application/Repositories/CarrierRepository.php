<?php

namespace App\Route\Application\Repositories;

use App\Route\Domain\Repositories\CarrierRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CarrierRepository implements CarrierRepositoryInterface
{
    public function findAll(): array
    {
        return DB::table('veda_clients')
            ->selectRaw("JSON_OBJECT('key', f_id, 'value', f_cname) as json")
            ->orderBy('f_cname')
            ->get()
            ->map(fn ($item) => json_decode($item->json, true))
            ->toArray();
    }
}
