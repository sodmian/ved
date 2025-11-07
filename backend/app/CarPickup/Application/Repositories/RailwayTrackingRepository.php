<?php

namespace App\CarPickup\Application\Repositories;

use App\CarPickup\Domain\Repositories\RailwayTrackingRepositoryInterface;
use Illuminate\Support\Facades\DB;

class RailwayTrackingRepository implements RailwayTrackingRepositoryInterface
{
    protected readonly array $linkedTables;

    protected string $primaryKey = 'parent_route_id';

    protected string $table = 'view_carpickup_railway_tracking';

    public function __construct()
    {
        // todo
        $this->linkedTables = [
            'parent_route_arrive_date' => ['veda_routes', 'f_p2dt'],
            'parent_route_comment' => ['veda_routes', 'f_com'],
            'parent_route_status' => ['veda_routes', 'f_status'],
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
            DB::table('veda_routes_ktk')
                ->where('f_routeid', $id)
                ->update([$key => $value]);
        }

        return $this->findById($id);
    }
}
