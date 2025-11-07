<?php

namespace App\CarPickup\Application\Repositories;

use App\CarPickup\Domain\Repositories\CarPickupRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CarPickupRepository implements CarPickupRepositoryInterface
{
    protected readonly array $linkedTables;

    protected string $primaryKey = 'route_id';

    protected string $table = 'view_carpickup';

    public function __construct()
    {
        // todo
        $this->linkedTables = [
            'ktk_back_instruction' => ['veda_routes', 'f_instruction'],
            'route_arrive_address' => ['veda_routes', 'f_p2adr'],
            'route_arrive_date' => ['veda_routes', 'f_p2dt'],
            'route_carrier' => ['veda_routes', 'f_clntid'],
            'route_comment' => ['veda_routes', 'f_com'],
            'route_departure_date' => ['veda_routes', 'f_p1dt'],
            'route_status' => ['veda_routes', 'f_status'],
        ];
    }

    public function findAll(): array
    {
        return DB::table($this->table)
            ->limit(50)
            ->get()
            ->toArray();
    }

    public function findById(int $id): array
    {
        return (array) DB::table($this->table)
            ->where($this->primaryKey, $id)
            ->first();
    }

    public function findByIds(array $ids): array
    {
        return DB::table($this->table)
            ->whereIn($this->primaryKey, $ids)
            ->get()
            ->toArray();
    }

    public function update(int $id, string $key, mixed $value): array
    {
        // todo
        if (array_key_exists($key, $this->linkedTables)) {
            $table = $this->linkedTables[$key][0];
            $key = $this->linkedTables[$key][1];

            DB::table($table)
                ->where('f_id', $id)
                ->update(['f_dttmupd' => now(), $key => $value]);
        } else {
            // todo
            $key = 'ktk_gweight' == $key ? 'f_gweight_ktk' : ('ktk_nweight' == $key ? 'f_nweight_ktk' : $key);

            DB::table('veda_routes_ktk')
                ->where('f_routeid', $id)
                ->update([$key => $value]);
        }

        return $this->findById($id);
    }
}
