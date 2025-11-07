<?php

namespace App\Customs\Application\Repositories;

use App\Customs\Domain\Repositories\CustomsRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CustomsRepository implements CustomsRepositoryInterface
{
    protected readonly array $linkedTables;

    protected string $primaryKey = 'custom_id';

    protected string $table = 'view_customs_detail';

    public function __construct()
    {
        // todo
        $this->linkedTables = [
            'custom_status' => ['veda_dt', 'f_status'],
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
            DB::table('view_custom')
                ->where($this->primaryKey, $id)
                ->update([$key => $value]);
        }

        return $this->findById($id);
    }
}
