<?php

namespace App\Customs\Application\Repositories;

use App\Customs\Domain\Repositories\DeclarantRepositoryInterface;
use App\User\Domain\Repositories\UserRepositoryInterface;
use Illuminate\Support\Facades\DB;

class DeclarantRepository implements DeclarantRepositoryInterface
{
    public function findAll(int $type): array
    {
        // todo
        if (in_array($type, [2, 4, 5])) {
            return array_map(
                fn ($item) => ['key' => $item->id, 'value' => $item->name],
                app()->make(UserRepositoryInterface::class)->findAll()
            );
        } else {
            return DB::table('veda_clients')
                ->selectRaw("JSON_OBJECT('key', f_id, 'value', f_cname) as json")
                ->orderBy('f_cname')
                ->get()
                ->map(fn ($item) => json_decode($item->json, true))
                ->toArray();
        }
    }

    public function findAllTypes(): array
    {
        return DB::table('veda_spr')
            ->selectRaw("JSON_OBJECT('key', f_num, 'value', f_name) as json")
            ->where(['f_type' => 28, 'f_isuse' => 1])
            ->orderBy('f_name')
            ->get()
            ->map(fn ($item) => json_decode($item->json, true))
            ->toArray();
    }
}
