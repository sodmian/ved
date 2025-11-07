<?php

namespace App\Insurance\Application\Repositories;

use App\Insurance\Domain\Repositories\InsuranceRepositoryInterface;
use Illuminate\Support\Facades\DB;

class InsuranceRepository implements InsuranceRepositoryInterface
{
    protected readonly array $linkedTables;

    protected string $primaryKey = 'insur_id';

    protected string $table = 'view_insurance';

    public function __construct()
    {
        // todo
        $this->linkedTables = [
            'insurance_status' => ['veda_ensures', 'f_status'],
        ];
    }

    public function findAll(): array
    {
        return DB::table($this->table)
            ->limit(50)
            ->get()
            ->toArray();
    }

    public function findAllStatuses(): array
    {
        return DB::table('veda_spr')
            ->selectRaw("JSON_OBJECT('key', f_num, 'value', f_name) as json")
            ->where(['f_type' => 19, 'f_isuse' => 1])
            ->orderBy('f_name')
            ->get()
            ->map(fn ($item) => json_decode($item->json, true))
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

    public function update(int $id, $key, $value): array
    {
        // todo
        if (array_key_exists($key, $this->linkedTables)) {
            $table = $this->linkedTables[$key][0];
            $key = $this->linkedTables[$key][1];

            DB::table($table)
                ->where('f_id', $id)
                ->update([$key => $value]);
        } else {
            DB::table($this->table)
                ->where($this->primaryKey, $id)
                ->update([$key => $value]);
        }

        return $this->findById($id);
    }
}
