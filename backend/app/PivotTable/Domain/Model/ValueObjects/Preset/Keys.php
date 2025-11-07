<?php

namespace App\PivotTable\Domain\Model\ValueObjects\Preset;

use App\Common\Domain\ValueObjectArray;
use App\Common\Infrastructure\Laravel\Middleware\DynamicQuery;
use App\PivotTable\Application\Repositories\Services\PivotTableQueryService;

final class Keys extends ValueObjectArray
{
    public const COLON_KEY = '0x7C';

    public const V_BAR_KEY = '0x3A';

    public readonly array $keys;

    public function __construct()
    {
        $this->keys = [
            'columnRowsKey' => PivotTableQueryService::COLUMN_ROWS_KEY,
            'colonKey' => Keys::COLON_KEY,
            'vBarKey' => Keys::V_BAR_KEY,
            'dynamicQuery' => [
                'paramKey' => DynamicQuery::PARAM_KEY,
                'paramColumnKey' => DynamicQuery::PARAM_COLUMN_KEY,
                'paramTableKey' => DynamicQuery::PARAM_TABLE_KEY,
                'paramConditionKey' => DynamicQuery::PARAM_CONDITION_KEY,
            ],
        ];

        parent::__construct($this->keys);
    }

    public function jsonSerialize(): array
    {
        return $this->keys;
    }
}
