<?php

declare(strict_types=1);

namespace App\PivotTable\Domain\Model;

use App\Common\Domain\AggregateRoot;
use App\PivotTable\Domain\Exceptions\CalculatedColumnsException;
use App\PivotTable\Domain\Exceptions\CannotDataValueException;
use App\PivotTable\Domain\Exceptions\CannotFormatDataException;
use App\PivotTable\Domain\Exceptions\CompareDisplayTypeException;
use App\PivotTable\Domain\Exceptions\MatchDataThroughFiltersException;
use App\PivotTable\Domain\Exceptions\NotYetImplementedException;
use App\PivotTable\Domain\Exceptions\ValuesException;
use App\PivotTable\Domain\Model\ValueObjects\PivotTable\Columns;
use App\PivotTable\Domain\Model\ValueObjects\PivotTable\Fields;
use App\PivotTable\Domain\Model\ValueObjects\PivotTable\Filters;
use App\PivotTable\Domain\Model\ValueObjects\PivotTable\Rows;
use App\PivotTable\Domain\Model\ValueObjects\PivotTable\Values;

class PivotTable extends AggregateRoot
{
    public const TYPE_VAL = 'TYPE_VAL';

    public const TYPE_ROW = 'TYPE_ROW';

    public const TYPE_COL = 'TYPE_COL';

    public const TYPE_COMP = 'TYPE_COMP';

    public const COLOR_ALL = 0;

    public const COLOR_BY_ROW = 1;

    public const COLOR_BY_COL = 2;

    public const SYSTEM_FIELDS = ['_type'];

    protected int $decimalPrecision = 0; // Round to the nearest integer by default (0 decimals)

    protected array $recordset;

    protected array $table = [];

    protected array $rawTable = [];

    protected array $calculatedColumns = [];

    protected bool $ignoreBlanks = false;

    protected int $colorBy = PivotTable::COLOR_ALL;

    protected string $colorLow;

    protected string $colorHigh;

    protected array $colorOf = [];

    protected array $cacheRowsUniqueValues = [];

    protected array $cacheColumnsUniqueValues = [];

    protected bool $sourceIs2DTable = false;

    private function __construct(
        $recordset,
        public readonly Filters $filters,
        public readonly Columns $columns,
        public readonly Rows $rows,
        public readonly Values $values
    ) {
        $this->recordset = $recordset;
    }

    public static function create($recordset): PivotTable
    {
        return new self(
            $recordset,
            new Filters(),
            new Columns(),
            new Rows(),
            new Values(),
        );
    }

    // Transform 2D relational array to PivotTable readable format
    public static function createFrom2DArray($recordset, $columnTitle, $rowDesc): PivotTable
    {
        $pivotTable = [[], ...$recordset];

        $arrayRows = array_keys($pivotTable);

        foreach ($pivotTable as $rowName => $rowContent) {
            $pivotTable[$rowName]['_type'] = PivotTable::TYPE_COL;

            foreach ($rowContent as $valueName => $value) {
                $pivotTable[$rowName][$valueName] = ['_type' => PivotTable::TYPE_VAL, '_val' => $value];
            }
        }

        $pivotTable['_type'] = PivotTable::TYPE_ROW;

        $rowTitles = $arrayRows; // Create a new instance of PivotTable and pass our data in

        array_unshift($rowTitles, $rowDesc.' &#8595;');

        $pivot = new self(
            $pivotTable,
            new Filters(),
            new Columns(),
            new Rows(),
            new Values(),
        );

        $pivot->set2DArgs($rowTitles, $columnTitle);

        return $pivot;
    }

    // Transform 1D relational array to PivotTable readable format
    public static function createFrom1DArray($recordset, $columnTitle, $rowDesc): PivotTable
    {
        $pivotTable = [[], ...$recordset];
        $pivotTable['_type'] = PivotTable::TYPE_ROW;

        $rowTitles = []; // Create a new instance of PivotTable and pass our data in

        if (!is_null($rowDesc)) {
            array_unshift($rowTitles, $rowDesc);
        }

        $pivot = new self(
            $pivotTable,
            new Filters(),
            new Columns(),
            new Rows(),
            new Values()
        );

        $pivot->set2DArgs($rowTitles, $columnTitle);

        return $pivot;
    }

    public function set2DArgs($rowTitles, $columnTitle): void
    {
        $this->rows->setTitles($rowTitles);
        $this->columns->setTitles($columnTitle.' &#8594;');
        $this->sourceIs2DTable = true;
    }

    public function getTable(): array
    {
        return $this->table;
    }

    public function getRows(): array
    {
        return $this->rows->get();
    }

    public function getRowsTitles(): array
    {
        return $this->rows->getTitles();
    }

    public function getColumns(): array
    {
        return $this->columns->get();
    }

    public function getColumnsTitles(): array
    {
        return $this->columns->getTitles();
    }

    public function getValues(): array
    {
        return $this->values->get();
    }

    public function setValues(
        $values = [],
        $functions = Values::PIVOT_UNIQUE_VALUE_COUNT,
        $display = Values::DISPLAY_AS_VALUE,
        $titles = null
    ): static {
        $this->values->set($values, $functions, $display);

        if (!is_null($titles) && !is_array($titles)) {
            $titles = [$titles];
        }

        $this->columns->setTitles($titles); // these fallbacks in case of "0 columns" (that is, only values)

        return $this;
    }

    public function setValueFunctions($functions = Values::PIVOT_UNIQUE_VALUE_COUNT): static
    {
        $this->values->setFunctions($functions);

        return $this;
    }

    public function setColumns($columns, $titles = null): static
    {
        $this->columns->set($columns, $titles);

        return $this;
    }

    public function setRows($rows, $titles = null): static
    {
        $this->rows->set($rows, $titles);

        return $this;
    }

    public function setIgnoreBlankValues(): static
    {
        $this->ignoreBlanks = true;

        return $this;
    }

    // setting FROM->TO colors (for color-coding)
    public function setColorRange($low = '#00af5d', $high = '#ff0017', $colorBy = null): static
    {
        if (is_null($colorBy)) {
            $colorBy = PivotTable::COLOR_ALL;
        }

        $this->colorBy = $colorBy;
        $this->colorLow = $low;
        $this->colorHigh = $high;

        return $this;
    }

    // in case we have no data, we could omit it if flag set
    protected function cleanBlanks(&$point = null): ?int
    {
        if (!$this->ignoreBlanks) {
            return null;
        }

        $countNonBlank = 0;

        if (PivotTable::isDataLevel($point)) {
            if (!is_array($point)) {
                return !empty($point) ? 1 : 0;
            } elseif (0 == strcmp((string) $point['_type'], PivotTable::TYPE_COMP)) {
                $dataValues = PivotTable::pivotArrayValues($point);

                for ($i = 0; $i < count($dataValues); ++$i) {
                    if (!empty($dataValues[$i])) {
                        ++$countNonBlank;
                    }
                }

                return $countNonBlank;
            } elseif (0 == strcmp((string) $point['_type'], PivotTable::TYPE_VAL)) {
                $dataValues = PivotTable::pivotArrayValues($point);

                for ($i = 0; $i < count($dataValues); ++$i) {
                    if (!empty($dataValues[$i])) {
                        ++$countNonBlank;
                    }
                }

                return $countNonBlank;
            }
        }

        $pointKeys = array_keys($point);

        for ($i = count($pointKeys) - 1; $i >= 0; --$i) {
            if (PivotTable::isSystemField($pointKeys[$i])) {
                continue;
            }

            if ($this->cleanBlanks($point[$pointKeys[$i]]) > 0) {
                ++$countNonBlank;
            } elseif (isset($point['_type']) && 0 == strcmp((string) $point['_type'], PivotTable::TYPE_ROW)) {
                unset($point[$pointKeys[$i]]);
            }
        }

        return $countNonBlank;
    }

    public function setSortColumns($sortBy): static
    {
        $this->columns->setSort($sortBy);

        return $this;
    }

    public function setSortRows($sortBy): static
    {
        $this->rows->setSort($sortBy);

        return $this;
    }

    public function addCalculatedColumns($colName, $calcFunction, $extraParams = null): static
    {
        if (!is_array($colName) && !is_array($calcFunction)) {
            $colName = [$colName];
            $calcFunction = [$calcFunction];
            $extraParams = array_fill(0, 1, $extraParams);
        } elseif (count($colName) != count($calcFunction)) {
            throw new CalculatedColumnsException('Column name and function count mismatch');
        }
        for ($i = 0; $i < count($colName); ++$i) {
            $calcCol = [];
            $calcCol['name'] = $colName[$i];

            if (!function_exists($calcFunction[$i])) {
                throw new CalculatedColumnsException('Calculated Column function '.$calcFunction[$i].' is not defined');
            }

            $calcCol['function'] = $calcFunction[$i];
            $calcCol['extra_params'] = $extraParams[$i];

            $this->calculatedColumns[] = $calcCol;
        }

        return $this;
    }

    public function addFilter(
        $column,
        $value,
        $compare = Filters::COMPARE_EQUAL,
        $match = Filters::FILTER_MATCH_ALL
    ): static {
        $this->filters->add($column, $value, $compare, $match);

        return $this;
    }

    public function addCustomFilter($filterFn, $extraParams = null): static
    {
        $this->filters->addCustom($filterFn, $extraParams);

        return $this;
    }

    private function filterCompare($source, $pattern): int
    {
        if (is_numeric($source) && is_numeric($pattern)) {
            return $source == $pattern ? 0 : -2;
        }

        return fnmatch($pattern, $source) ? 0 : -2;
    }

    // pass data through filters and see if it's a match
    public function matchDataThroughFilters($rsRow): bool
    {
        for ($i = 0; $i < count($this->filters->get()); ++$i) {
            switch ($this->filters->get()[$i]['type']) {
                case Filters::FILTER_PIVOT:
                    if (is_array($this->filters->get()[$i]['value'])) {
                        $matches = 0;

                        for ($j = 0; $j < count($this->filters->get()[$i]['value']); ++$j) {
                            switch ($this->filters->get()[$i]['compare']) {
                                case Filters::COMPARE_EQUAL:
                                    $matches += (
                                        0 == $this->filterCompare(
                                            $rsRow[$this->filters->get()[$i]['column']],
                                            $this->filters->get()[$i]['value'][$j]
                                        ) ? 1 : 0
                                    );
                                    break;
                                case Filters::COMPARE_NOT_EQUAL:
                                    $matches = (
                                        0 == $this->filterCompare(
                                            $rsRow[$this->filters->get()[$i]['column']],
                                            $this->filters->get()[$i]['value'][$j]
                                        ) ? 0 : 1
                                    );
                                    break;
                                default:
                                    $errorMessage = 'Compare function '.$this->filters->get()[$i]['compare'].' not defined.';
                                    throw new MatchDataThroughFiltersException($errorMessage);
                            }
                        }

                        switch ($this->filters->get()[$i]['match']) {
                            case Filters::FILTER_MATCH_ALL:
                                $filterResult = ($matches == count($this->filters->get()[$i]['value']));
                                break;
                            case Filters::FILTER_MATCH_NONE:
                                $filterResult = (0 == $matches);
                                break;
                            case Filters::FILTER_MATCH_ANY:
                                $filterResult = ($matches > 0);
                                break;
                            default:
                                $errorMessage = 'FILTER_MATCH function '.$this->filters->get()[$i]['match'].' not defined.';
                                throw new MatchDataThroughFiltersException($errorMessage);
                        }
                    } else {
                        if (!isset($rsRow[$this->filters->get()[$i]['column']])) {
                            $errorMessage = 'Filter: No such column '.$this->filters->get()[$i]['column'];
                            throw new MatchDataThroughFiltersException($errorMessage);
                        }

                        switch ($this->filters->get()[$i]['compare']) {
                            case Filters::COMPARE_EQUAL:
                                $filterResult = 0 == $this->filterCompare(
                                    $rsRow[$this->filters->get()[$i]['column']],
                                    $this->filters->get()[$i]['value']
                                );
                                break;
                            case Filters::COMPARE_NOT_EQUAL:
                                $filterResult = 0 != $this->filterCompare(
                                    $rsRow[$this->filters->get()[$i]['column']],
                                    $this->filters->get()[$i]['value']
                                );
                                break;
                            default:
                                $errorMessage = 'Compare function '.$this->filters->get()[$i]['compare'].' not defined.';
                                throw new MatchDataThroughFiltersException($errorMessage);
                        }
                    }

                    if (!$filterResult) {
                        return false;
                    }
                    break;
                case Filters::FILTER_USER_DEFINED:
                    // @todo: Not yet implemented!
                    throw new NotYetImplementedException('Filters::FILTER_USER_DEFINED');
                default:
                    throw new MatchDataThroughFiltersException('Undefined Filter Type: '.$this->filters->get()[$i]['_type']);
            }
        }

        return true;
    }

    // Produce calculated columns
    protected function calculateColumns(): static
    {
        $recordsetRows = count($this->recordset);

        foreach ($this->calculatedColumns as $calcCol) {
            $colName = $calcCol['name'];
            $colFn = $calcCol['function'];
            $extraParams = $calcCol['extra_params'];

            for ($i = 0; $i < $recordsetRows; ++$i) {
                if (!empty($extraParams)) {
                    $newColValues = call_user_func($colFn, $this->recordset, $i, $extraParams);
                } else {
                    $newColValues = call_user_func($colFn, $this->recordset, $i);
                }

                if (!is_array($newColValues)) {
                    $this->recordset[$i][$colName] = $newColValues;
                } else {
                    foreach ($newColValues as $key => $val) {
                        $this->recordset[$i][$colName.'_'.$key] = $val;
                    }
                }
            }
        }

        return $this;
    }

    // TODO очень запутанный и непонятный метод. нужно рефакторить
    // generate the pivot table; internal representation
    public function generate(): array|static
    {
        $table = [];

        if (empty($this->recordset)) {
            return $table;
        }

        if (!$this->sourceIs2DTable) {
            // Calculate all CALCULATED COLUMNS
            $this->calculateColumns();

            // Initialize with an empty list for each row and column
            $rowsUniqueValues = &$this->cacheRowsUniqueValues;
            for ($i = 0; $i < count($this->rows->get()); ++$i) {
                $rowsUniqueValues[$this->rows->get()[$i]] = [];
            }

            $columnsUniqueValues = &$this->cacheColumnsUniqueValues;
            for ($i = 0; $i < count($this->columns->get()); ++$i) {
                $columnsUniqueValues[$this->columns->get()[$i]] = [];
            }

            // Iterate through the dataset and add the unique values of interest to the respective arrays
            foreach ($this->recordset as $rsRow) {
                if (!$this->matchDataThroughFilters($rsRow)) {
                    continue;
                }

                // Excluded due to filter
                foreach ($this->columns->get() as $col) {
                    if (!in_array($rsRow[$col], $columnsUniqueValues[$col])) {
                        $columnsUniqueValues[$col][] = $rsRow[$col];
                    }
                }

                foreach ($this->rows->get() as $rowTitle) {
                    if (!in_array($rsRow[$rowTitle], $rowsUniqueValues[$rowTitle])) {
                        $rowsUniqueValues[$rowTitle][] = $rsRow[$rowTitle];
                    }
                }
            }

            // Sort columns and rows names
            foreach ($this->columns->get() as $col) {
                $sort = $this->columns->getSort();

                if (Fields::SORT_ASC == $sort || Fields::SORT_DESC == $sort) { // Natural compare algorithm
                    natsort($columnsUniqueValues[$col]);

                    if (Fields::SORT_DESC == $sort) {
                        $columnsUniqueValues[$col] = array_reverse($columnsUniqueValues[$col]);
                    }
                } else { // User defined sort algorithm
                    usort($columnsUniqueValues[$col], function ($a, $b) {
                        if ($a == $b) {
                            return 0;
                        }

                        return ($a < $b) ? -1 : 1;
                    });
                }
            }

            foreach ($this->rows->get() as $row) {
                $sort = $this->rows->getSort();

                if (Fields::SORT_ASC == $sort || Fields::SORT_DESC == $sort) { // Natural compare algorithm
                    natsort($rowsUniqueValues[$row]);

                    if (Fields::SORT_DESC == $this->rows->getSort()) {
                        $rowsUniqueValues[$row] = array_reverse($rowsUniqueValues[$row]);
                    }
                } else { // User defined sort algorithm
                    usort($rowsUniqueValues[$row], function ($a, $b) {
                        if ($a == $b) {
                            return 0;
                        }

                        return ($a < $b) ? -1 : 1;
                    });
                }
            }

            // Create an associative array with all the value fields (for all rows)
            $valuesAssoc = [];
            for ($i = 0; $i < count($this->values->get()); ++$i) {
                $newValuesAssoc = [];
                $newValuesAssoc['_type'] = PivotTable::TYPE_VAL;
                $newValuesAssoc['_val'] = null;
                $valuesAssoc[$this->values->get()[$i]] = $newValuesAssoc;
            }

            // Create an associative array with all the unique values for all the columns
            $columnsAssoc = $valuesAssoc;
            for ($i = count($this->columns->get()) - 1; $i >= 0; --$i) {
                $newColumnsAssoc = [];
                $newColumnsAssoc['_type'] = PivotTable::TYPE_COL;

                $curColValues = $columnsUniqueValues[$this->columns->get()[$i]];
                foreach ($curColValues as $value) {
                    $newColumnsAssoc[$value] = $columnsAssoc;
                }

                $columnsAssoc = $newColumnsAssoc;
            }

            // Create an associative array with all the unique values for all the rows
            $rowsAssoc = $columnsAssoc;
            for ($i = count($this->rows->get()) - 1; $i >= 0; --$i) { // Each row starts with all the columns
                $newRowsAssoc = [];
                $newRowsAssoc['_type'] = PivotTable::TYPE_ROW;
                $curRowValues = $rowsUniqueValues[$this->rows->get()[$i]];

                foreach ($curRowValues as $value) {
                    $newRowsAssoc[$value] = $rowsAssoc;
                }

                $rowsAssoc = $newRowsAssoc;
            }

            $table = $rowsAssoc;

            // Iterate throughout the recordset and fill the table
            foreach ($this->recordset as $rsRow) {
                if (!$this->matchDataThroughFilters($rsRow)) { // Excluded due to filter
                    continue;
                }

                // Traverse and find the right row and column
                $topPoint = &$table;
                for ($i = 0; $i < count($this->rows->get()); ++$i) {
                    $topPoint = &$topPoint[$rsRow[$this->rows->get()[$i]]];
                }

                for ($i = 0; $i < count($this->columns->get()); ++$i) {
                    $topPoint = &$topPoint[$rsRow[$this->columns->get()[$i]]];
                }

                // Record current data (depends on our PIVOT_VALUE function)
                foreach ($this->values->get() as $valInd => $val) {
                    if (is_null($rsRow[$val])) { // ignore null values
                        continue;
                    }

                    $point = &$topPoint[$val];
                    $valuePoint = &$point['_val'];
                    // make sure we "label" this as a value level array (needed for "no columns" cases)
                    $point['_type'] = PivotTable::TYPE_VAL;

                    $valueFunction = $this->values->getFunctions()[$valInd];

                    switch ($valueFunction) {
                        case Values::PIVOT_VALUE_COUNT:
                            if (is_null($valuePoint)) {
                                $valuePoint = 1;
                            } else {
                                // TODO необходимо префакторить. PHPStan выдает ошибку
                                /*
                                 *  Cannot use ++ on array<int|string, array<int|string, array<int|string, array<int|string, 'TYPE_VAL'|array{_type: 'TYPE_VAL', _val:
                                 *  null}|null>|(literal-string&non-falsy-string)|null>|(literal-string&non-falsy-string)|null>|(literal-string&non-falsy-string)|null>|(literal-string&non-falsy-string).
                                 */
                                /* @phpstan-ignore-next-line */
                                ++$valuePoint;
                            }
                            break;
                        case Values::PIVOT_UNIQUE_VALUE_COUNT:
                            $uniqueValues = $uniqueValues ?? [];

                            $value = implode('', array_values(
                                array_map(
                                    fn ($key) => $rsRow[$key],
                                    array_unique([...$this->rows->get(), ...$this->columns->get(), $val])
                                )
                            ));

                            if (!in_array($value, $uniqueValues)) {
                                if (is_null($valuePoint)) {
                                    $valuePoint = 1;
                                } else {
                                    // TODO необходимо префакторить. PHPStan выдает ошибку
                                    /*
                                     *  Cannot use ++ on array<int|string, array<int|string, array<int|string, array<int|string, 'TYPE_VAL'|array{_type: 'TYPE_VAL', _val:
                                     *  null}|null>|(literal-string&non-falsy-string)|null>|(literal-string&non-falsy-string)|null>|(literal-string&non-falsy-string)|null>|(literal-string&non-falsy-string).
                                     */
                                    /* @phpstan-ignore-next-line */
                                    ++$valuePoint;
                                }

                                $uniqueValues[] = $value;
                            }
                            break;
                        case Values::PIVOT_VALUE_SUM:
                            if (!is_numeric($rsRow[$val])) {
                                throw new ValuesException("Value '$rsRow[$val]' is not a number");
                            }

                            if (is_null($valuePoint)) {
                                $valuePoint = $rsRow[$val];
                            } else {
                                // TODO необходимо префакторить. PHPStan выдает ошибку
                                /*
                                 * Binary operation "+=" between array<int|string, array<int|string, array<int|string, array<int|string, 'TYPE_VAL'|array{_type: 'TYPE_VAL', _val:
                                 * null}|null>|(literal-string&non-falsy-string)|null>|(literal-string&non-falsy-string)|null>|(literal-string&non-falsy-string)|null>|(literal-string&non-falsy-string)
                                 * and float|int|numeric-string results in an error.
                                 */
                                /* @phpstan-ignore-next-line */
                                $valuePoint += $rsRow[$val];
                            }
                            break;
                        default:
                            throw new ValuesException('Value function not defined in PivotTable: '.$valueFunction);
                    }
                }
            }

            $this->cleanBlanks($table);
        } else {
            $table = $this->recordset; // Source was a 2D table (prepared)
        }

        $this->rawTable = [[], ...$table]; // Clone array to "raw table" (used for comparisons)
        $this->formatData($table);
        $this->colorData($table);

        $this->table = $table;

        return $this;
    }

    protected static function isSystemField($fieldName): bool
    {
        for ($i = 0; $i < count(PivotTable::SYSTEM_FIELDS); ++$i) {
            if (0 == strcmp((string) $fieldName, PivotTable::SYSTEM_FIELDS[$i])) {
                return true;
            }
        }

        return false;
    }

    protected static function isDeepestLevel($row): bool
    {
        foreach ($row as $key => $child) {
            if (PivotTable::isSystemField($key)) {
                continue;
            }

            if (isset($child['_type'])) {
                return false;
            }
        }

        return true;
    }

    protected static function isDataLevel($row): bool
    {
        return !is_array($row) || (isset($row['_type'])
                && (0 == strcmp((string) $row['_type'], PivotTable::TYPE_VAL)
                    || 0 == strcmp((string) $row['_type'], PivotTable::TYPE_COMP)));
    }

    // returns actual value even when formatted
    private function getValueFromFormat($a): ?float
    {
        if (is_null($a)) {
            return null;
        }

        switch ($this->values->getDisplay()) {
            case Values::DISPLAY_AS_PERCENTAGE_DEEPEST_LEVEL:
                $a = round((int) substr($a, 0, strpos($a, '%')), $this->decimalPrecision);
                break;
            case Values::DISPLAY_AS_VALUE_AND_PERCENTAGE_DEEPEST_LEVEL:
                $a = round(
                    (int) substr($a, strpos($a, '(') + 1, strpos($a, ')') - 1),
                    $this->decimalPrecision
                );
                break;
            case Values::DISPLAY_AS_VALUE:
                // @todo: Not yet implemented!
                throw new NotYetImplementedException('Values::DISPLAY_AS_VALUE');
            default:
                throw new CompareDisplayTypeException($this->values->getDisplay());
        }

        return $a;
    }

    private function getEdgeValue($a, $b, $findMax = true)
    {
        if (is_null($a)) {
            return $b;
        }

        if (is_null($b)) {
            return $a;
        }

        if ($findMax) {
            return max($a, $b);
        } else {
            return min($a, $b);
        }
    }

    private function findMax(&$row, $findMax = true)
    {
        if (PivotTable::isDataLevel($row)) {
            $v = PivotTable::pivotArrayValues($row);

            if (empty($v)) {
                return null;
            }

            $find = $this->getValueFromFormat($v[0]);

            for ($i = 1; $i < count($v); ++$i) {
                $find = $this->getEdgeValue($find, $this->getValueFromFormat($v[$i]), $findMax);
            }
        } else {
            $find = null;
            $k = PivotTable::pivotArrayKeys($row);

            for ($i = 0; $i < count($k); ++$i) {
                $find = $this->getEdgeValue($find, PivotTable::findMax($row[$k[$i]], $findMax), $findMax);
            }
        }

        return $find;
    }

    private function findMin(&$row)
    {
        return $this->findMax($row, false);
    }

    private static function hexToRGB($hex): array
    {
        $hex = str_replace('#', '', $hex);
        $rgb = [];
        $rgb['r'] = hexdec(substr($hex, 0, 2));
        $rgb['g'] = hexdec(substr($hex, 2, 2));
        $rgb['b'] = hexdec(substr($hex, 4, 2));

        return $rgb;
    }

    // Used when coloring, gives color in html (for hex)
    private function getColorOf(): string
    {
        // @todo: temporarily disabled
        return 'inherit';
    }

    // @todo: needs re-implementation
    // picks a color for each cell based on value
    private function colorData(&$row)
    {
        if (!isset($this->colorLow)) {
            return;
        }

        switch ($this->colorBy) {
            case PivotTable::COLOR_ALL:
                // 1. Find Min and Max Values
                $min = $this->findMin($row);
                $max = $this->findMax($row);

                // @debug: echo "min=$min and max=$max<br />";
                // Don't color if they're the same!
                if ($min == $max) {
                    return;
                }

                $stops = $max - $min + 1;

                // 2. Calculate colors from min to max value (gradient)
                // @todo: Bezier increments (smoother gradients)
                // NOTE: Another approach would be linear interpolation between 2 colors?
                $fromColor = PivotTable::hexToRGB($this->colorLow);
                $toColor = PivotTable::hexToRGB($this->colorHigh);
                $stepBy = [
                    'r' => (($fromColor['r'] - $toColor['r']) / ($stops - 1)),
                    'g' => (($fromColor['g'] - $toColor['g']) / ($stops - 1)),
                    'b' => (($fromColor['b'] - $toColor['b']) / ($stops - 1)),
                ];

                $curColor = [[], ...$fromColor];

                for ($i = $min; $i <= $max; ++$i) {
                    $this->colorOf[$i] = 'rgba('.$curColor['r'].','.$curColor['g'].','.$curColor['b'].',0.8)';
                    $curColor['r'] = floor($fromColor['r'] - $stepBy['r'] * $i);
                    $curColor['g'] = floor($fromColor['g'] - $stepBy['g'] * $i);
                    $curColor['b'] = floor($fromColor['b'] - $stepBy['b'] * $i);
                }

                break;
            case PivotTable::COLOR_BY_ROW:
                // @todo
                throw new NotYetImplementedException('PivotTable::COLOR_BY_ROW');
            case PivotTable::COLOR_BY_COL:
                // @todo
                throw new NotYetImplementedException('PivotTable::COLOR_BY_COL');
            default:
                throw new NotYetImplementedException('Cannot color data by '.$this->colorBy);
        }
    }

    private function getSumOf(&$d)
    {
        if (!is_array($d)) {
            return 0;
        }

        if (array_key_exists('_val', $d)) {
            return $d['_val'];
        } else {
            $sum = 0;

            foreach ($d as $k => $v) {
                $sum = $sum + $this->getSumOf($d[$k]);
            }

            return $sum;
        }
    }

    // Calculates the percentage out of sum given, sets the value (or appends)
    // making the _val field "3 (23%)" or "23%"
    private function setAsPercentageOf(&$d, $sum, $keepValue = false)
    {
        if (!is_array($d)) {
            return;
        }

        if (0 == $sum) {
            return;
        }

        if (array_key_exists('_val', $d)) {
            $actualValue = $d['_val'];

            if (empty($actualValue)) {
                $actualValue = 0;
            }

            $d['_val'] = round($actualValue * 100 / $sum, $this->decimalPrecision);

            if ($keepValue) {
                $d['_val'] .= '% ('.$actualValue.')';
            }
        } else {
            foreach ($d as $k => $v) {
                $this->setAsPercentageOf($d[$k], $sum, $keepValue);
            }
        }
    }

    // Formats the values as requested in class variable "$this->values->getDisplay()" (e.g. % by column)
    private function formatData(&$row)
    {
        switch ($this->values->getDisplay()) {
            case Values::DISPLAY_AS_VALUE:
                return;
            case Values::DISPLAY_AS_VALUE_AND_PERCENTAGE_ROW:
            case Values::DISPLAY_AS_PERCENTAGE_ROW:
            case Values::DISPLAY_AS_VALUE_AND_PERCENTAGE_COL:
            case Values::DISPLAY_AS_PERCENTAGE_COL:
                if (!is_array($row)) { // Empty table
                    return;
                }

                $type = PivotTable::TYPE_ROW;

                if (
                    in_array($this->values->getDisplay(), [
                        Values::DISPLAY_AS_VALUE_AND_PERCENTAGE_COL,
                        Values::DISPLAY_AS_PERCENTAGE_COL,
                    ])
                ) {
                    $type = PivotTable::TYPE_COL;
                }

                // BFS and reach the deepest row
                if (!empty($row) && array_key_exists('_type', $row) && 0 == strcmp((string) $row['_type'], $type)) {
                    $keys = array_keys($row);
                    $keyCount = count($keys);

                    for ($i = 0; $i < $keyCount; ++$i) {
                        $this->formatData($row[$keys[$i]]);
                    }

                    return;
                }

                // We are at columns level:
                // Sum up all VALUES
                $sum = $this->getSumOf($row);

                $keepValue = false;

                if (
                    in_array($this->values->getDisplay(), [
                        Values::DISPLAY_AS_VALUE_AND_PERCENTAGE_ROW,
                        Values::DISPLAY_AS_VALUE_AND_PERCENTAGE_COL,
                    ])
                ) {
                    $keepValue = true;
                }

                $this->setAsPercentageOf($row, $sum, $keepValue); // Calculate % of sum for each value:
                break;
            case Values::DISPLAY_AS_PERCENTAGE_DEEPEST_LEVEL:
            case Values::DISPLAY_AS_VALUE_AND_PERCENTAGE_DEEPEST_LEVEL:
                // @todo
                $errorMessage = 'DISPLAY_AS_PERCENTAGE_DEEPEST_LEVEL needs re-implementation. Displaying plain values.';
                throw new CannotFormatDataException($errorMessage);
            default:
                throw new CannotFormatDataException($this->values->getDisplay());
        }
    }

    public function toArray(): array
    {
        return $this->table;
    }

    public function toRawArray(): array
    {
        return $this->rawTable;
    }

    protected static function pivotArrayKeys($array): array
    {
        $keys = [];

        if (!is_array($array)) {
            return $keys;
        }

        foreach ($array as $key => $val) {
            if (PivotTable::isSystemField($key)) {
                continue;
            }

            $keys[] = $key;
        }

        return $keys;
    }

    protected static function pivotArrayValues(mixed $array): mixed
    {
        $values = [];

        if (!is_array($array)) {
            return $array;
        }

        foreach ($array as $key => $val) {
            if (PivotTable::isSystemField($key)) {
                continue;
            }

            $values[] = $val;
        }

        return $values;
    }

    // Counts number of children columns
    protected static function countChildrenCols($array, $sourceIs2DTable = false): int
    {
        $children = 0;

        if (!$sourceIs2DTable) {
            if (is_array($array) && isset($array['_type']) && PivotTable::TYPE_COL == $array['_type']) {
                foreach ($array as $colName => $colValue) {
                    if (PivotTable::isSystemField($colName)) {
                        continue;
                    }

                    $children += PivotTable::countChildrenCols($colValue);
                }
            }

            if (0 == $children) { // count self for colspan, if no children
                $children = 1;
            }
        } else {
            return count(PivotTable::pivotArrayKeys($array)) + 1;
        }

        return $children;
    }

    // Generates the html code for columns
    protected function getColHtml($colPoint, $rowSpace, $colDepth = 0, $isLeftmost = true): string
    {
        $html = '';

        if (is_array($colPoint) && count($this->columns->get()) - $colDepth > 0) {
            $newHtml = '';
            $willBeLeftmost = true;

            foreach ($colPoint as $colName => $colValue) {
                if (PivotTable::isSystemField($colName)) {
                    continue;
                }

                $newHtml .= $this->getColHtml($colValue, $rowSpace, $colDepth + 1, $willBeLeftmost);
                $willBeLeftmost = false;
                $html .= '<th colspan="'.$this->countChildrenCols($colValue).'">'.$colName.'</th>';
            }

            if (count($this->values->get()) - $colDepth > 0) {
                $html = str_repeat($html, count($this->values->get()) - $colDepth);
            }

            if (0 == $colDepth) {
                return '<tr>'.$rowSpace.$html.'</tr>'.$newHtml;
            } else {
                return ($isLeftmost ? $rowSpace : '').$html.$newHtml;
            }
        } else {
            return '';
        }
    }

    // Generates the html code to display the pivot table as an HTML table
    public function toHtml(): string
    {
        $rowSpace = str_repeat('<th></th>', count($this->rows->get()));

        // Print Column Values (final level)
        $colPoint = isset(PivotTable::pivotArrayValues($this->table)[0]) ? PivotTable::pivotArrayValues($this->table)[0] : null;
        $rowDepth = 1;

        while (!is_null($colPoint) && count($this->rows->get()) - $rowDepth > 0) {
            $colPoint = isset(PivotTable::pivotArrayValues($colPoint)[0]) ? PivotTable::pivotArrayValues($colPoint)[0] : null;
            ++$rowDepth;
        }

        $htmlCols = $this->getColHtml($colPoint, $rowSpace);
        $colWidth = $this->countChildrenCols($colPoint, $this->sourceIs2DTable);

        $topColTitleHtml = '<th colspan="'.$colWidth.'">(No title)</th>';

        if (isset($this->columns->getTitles()[0])) {
            $topColTitleHtml = '<th colspan="'.$colWidth.'">'.$this->columns->getTitles()[0].'</th>';
        }

        // If multi-values, use multiple column titles (for additional values)
        if (count($this->values->get()) > 1) {
            for ($i = 1; $i < count($this->columns->getTitles()); ++$i) {
                $topColTitleHtml .= '<th colspan="'.$colWidth.'">'.$this->columns->getTitles()[$i].'</th>';
            }
        }

        $htmlRowTitles = '<tr>';

        for ($i = 0; $i < count($this->rows->get()); ++$i) {
            $htmlRowTitles .= '<th class="row_title">'.$this->rows->getTitles()[$i].'</th>';
        }

        $htmlRowTitles .= '</tr>';

        $html = '<table><thead><tr>'.$rowSpace
            .$topColTitleHtml.'</tr>'.$htmlCols.$htmlRowTitles.'</thead>';

        // Print the data of the table
        foreach ($this->table as $rowKey => $rowData) {
            $html .= $this->htmlValues($rowKey, $rowData, 0);
        }

        $html .= '</table>';

        return $html;
    }

    protected function getDataValue($row)
    {
        if (is_array($row) && (isset($row['_val']) || 0 == strcmp((string) $row['_val'], ''))) {
            return $row['_val'];
        }

        throw new CannotDataValueException($row);
    }

    // Figures out where the actual value is and produces html code
    protected function htmlValues($key, $row, $levels, $type = null): string
    {
        $levelsHtml = str_repeat('<td></td>', $levels);

        if (!PivotTable::isDataLevel($row)) {
            $html = '';

            if (null == $type || 0 == strcmp((string) $type, PivotTable::TYPE_ROW)) {
                $html .= '<td>'.$key.'</td>';
            }

            foreach ($row as $head => $nest) {
                if (PivotTable::isSystemField($head)) {
                    continue;
                }

                $t = $row['_type'] ?? null;
                $newRow = $this->htmlValues($head, $nest, $levels + 1, $t);
                $html .= $newRow;
            }
            if (null == $type || 0 == strcmp((string) $type, PivotTable::TYPE_ROW)) {
                $html = '<tr>'.$levelsHtml.$html.'</tr>';
            }

            return $html;
        } else {
            if (
                isset($row['_type'])
                && 0 == strcmp((string) $row['_type'], PivotTable::TYPE_COMP)
            ) { // Deepest level row, with comparison data
                $c = '<td>';

                for ($i = 0; $i < count($row['_val']); ++$i) {
                    $c .= $row['_val'][$i];
                    if ($i + 1 < count($row['_val'])) {
                        $c .= ' &rarr; ';
                    }
                }

                $c .= '</td>';

                return $c;
            } elseif (
                isset($row['_type'])
                && 0 == strcmp((string) $row['_type'], PivotTable::TYPE_VAL)
            ) { // Deepest level row, with value data
                return '<td>'.$this->getDataValue($row).'</td>';
            } elseif (PivotTable::TYPE_ROW == $type) { // Deepest level row
                $html = '<tr>'.$levelsHtml.'<td>'.$key.'</td>';
                $html .= '<td style="background:'.$this->getColorOf().' !important">'.$row.'</td>';

                return $html.'</tr>';
            } else {
                if (0 == $levels) { // Deepest level column
                    if (PivotTable::isSystemField($key)) {
                        return '';
                    }

                    return '<tr><td>'.$key.'</td><td style="background:'.$this->getColorOf().' !important">'.$row.'</td></tr>';
                } else {
                    $inNest = ($levels - count($this->columns->get()) - count($this->rows->get()) + 1 > 0);

                    if (!$inNest) {
                        return '<td style="background:'.$this->getColorOf().' !important">'.$row.'</td>';
                    } else {
                        return '<td>'.$key.'</td><td style="background:'.$this->getColorOf().' !important">'.$row.'</td>';
                    }
                }
            }
        }
    }
}
