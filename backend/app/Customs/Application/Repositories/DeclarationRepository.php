<?php

namespace App\Customs\Application\Repositories;

use App\Customs\Domain\Repositories\DeclarationRepositoryInterface;
use Illuminate\Support\Facades\DB;

class DeclarationRepository implements DeclarationRepositoryInterface
{
    public function findAllStatuses(): array
    {
        return DB::table('veda_spr')
            ->selectRaw("JSON_OBJECT('key', f_num, 'value', f_name) as json")
            ->where(['f_type' => 34, 'f_isuse' => 1])
            ->orderBy('f_name')
            ->get()
            ->map(fn ($item) => json_decode($item->json, true))
            ->toArray();
    }
}
