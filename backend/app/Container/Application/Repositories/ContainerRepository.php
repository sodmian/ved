<?php

namespace App\Container\Application\Repositories;

use App\Container\Domain\Repositories\ContainerRepositoryInterface;
use Illuminate\Support\Facades\DB;

class ContainerRepository implements ContainerRepositoryInterface
{
    protected string $table = 'veda_ktk';

    public function findAllStatuses(): array
    {
        return DB::table('veda_spr')
            ->selectRaw("JSON_OBJECT('key', f_num, 'value', f_name) as json")
            ->where(['f_type' => 37, 'f_isuse' => 1])
            ->orderBy('f_name')
            ->get()
            ->map(fn ($item) => json_decode($item->json, true))
            ->toArray();
    }
}
