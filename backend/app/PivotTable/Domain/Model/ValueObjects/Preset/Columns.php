<?php

namespace App\PivotTable\Domain\Model\ValueObjects\Preset;

use App\Common\Domain\Exceptions\RequiredException;
use App\Common\Domain\ValueObjectArray;

final class Columns extends ValueObjectArray
{
    public const EXCLUDE_KEY = 'exclude';

    public const SELECT_KEY = 'select';

    public const JSON_KEY = 'json';

    public const JSON_PATTERN_KEY = 'pattern';

    public const BIND_KEY = 'bind';

    private array $columns;

    public function __construct(?array $columns)
    {
        parent::__construct($columns);

        if (!$columns) {
            throw new RequiredException('columns');
        }

        $this->columns = $columns;
    }

    public function fillColumns(array $data): void
    {
        foreach ($data as $column) {
            if (array_key_exists($column->column_name, $this->columns)) {
                $columnsPoint = &$this->columns[$column->column_name];

                if (array_key_exists(self::JSON_PATTERN_KEY, $columnsPoint)) {
                    $columnsPoint['dataType'] = self::JSON_KEY;
                } else {
                    $columnsPoint['dataType'] = $column->data_type;
                }
            }
        }
    }

    public function jsonSerialize(): array
    {
        return $this->columns;
    }
}
