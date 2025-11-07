<?php

namespace App\Order\Application\Repositories;

use App\Order\Domain\Repositories\OrderRepositoryInterface;
use Illuminate\Support\Facades\DB;

class OrderRepository implements OrderRepositoryInterface
{
    private function findWithBaseQuery(array $ids = []): array
    {
        $query = DB::table('view_specs_detail');

        if (!empty($ids)) {
            $query->whereIn('spec_id', $ids);
        } else {
            $query->limit(50);
        }

        return $query->get()->toArray();
    }

    public function findAll(): array
    {
        return $this->findWithBaseQuery();
    }

    public function findAllStatuses(): array
    {
        return DB::table('veda_spr')
            ->selectRaw("JSON_OBJECT('key', f_num, 'value', f_name) as json")
            ->where(['f_type' => 6, 'f_isuse' => 1])
            ->orderBy('f_name')
            ->get()
            ->map(fn ($item) => json_decode($item->json, true))
            ->toArray();
    }

    public function findById(int $id): array
    {
        return (array) $this->findWithBaseQuery([$id])[0];
    }

    public function findByIds(array $ids): array
    {
        return $this->findWithBaseQuery($ids);
    }

    public function findBySearchText(string $searchText): array
    {
        $requestSpecifications = DB::table('view_specs')
            ->selectRaw('spec_id AS id, spec_name AS name, \'specifications\' AS group_name')
            ->where('spec_name', 'like', "%$searchText%");

        $requestCustomsDeclarationNum = DB::table('view_custom')
            ->selectRaw('custom_spec_id AS id, custom_num AS name, \'customs_declarations\' AS group_name')
            ->where('custom_num', 'like', "%$searchText%");

        return $requestSpecifications
            ->union($requestCustomsDeclarationNum)
            ->limit(50)
            ->get()
            ->toArray();
    }

    public function update(int $id, string $key, mixed $value): array
    {
        DB::table('veda_specs')
            ->where('f_id', $id)
            ->update([$key => $value]);

        return $this->findById($id);
    }
}
