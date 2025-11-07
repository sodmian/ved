<?php

namespace App\PivotTable\Application\Mappers;

use App\PivotTable\Domain\Model\ValueObjects\Preset\Columns;

class PresetMapper
{
    public static function columnDataFromXML(\SimpleXMLElement $element): array
    {
        $result = [];
        $indexesOfSelectedItems = [];

        foreach (iterator_to_array($element, false) as $item) {
            $name = (string) $item['name'];
            $resultPoint = &$result[$name];
            $resultPoint['description'] = (string) $item['description'];

            self::processExclude($item, $resultPoint);
            self::processSelect($item, $resultPoint, $indexesOfSelectedItems);
            self::processJson($item, $resultPoint);
            self::processBind($item, $resultPoint);
        }

        return $result;
    }

    private static function processExclude($item, &$resultPoint)
    {
        if ($item->exclude) {
            foreach (iterator_to_array($item->exclude, false) as $itemOfExclude) {
                $resultPoint[Columns::EXCLUDE_KEY][] = (string) $itemOfExclude['from'];
            }
        }
    }

    private static function processSelect($item, &$resultPoint, &$indexesOfSelectedItems)
    {
        if ($item->select) {
            foreach (iterator_to_array($item->select, false) as $selectedItem) {
                $key = (string) $selectedItem['in'];
                $indexesOfSelectedItems[$key] = ($indexesOfSelectedItems[$key] ?? -1) + 1;
                $resultPoint[Columns::SELECT_KEY][$key] = $indexesOfSelectedItems[$key];

                if ('values' === $key) {
                    $resultPoint['distinct'] = (string) $selectedItem['distinct'];
                    $resultPoint['function'] = (string) $selectedItem['function'];
                }
            }
        }
    }

    private static function processJson($item, &$resultPoint)
    {
        if ($item->json) {
            $values = [
                'key' => (string) $item->json['key'],
                'value' => (string) $item->json['value'],
            ];
            $resultPoint[Columns::JSON_PATTERN_KEY] = $values;
        }
    }

    private static function processBind($item, &$resultPoint)
    {
        if ($item->bind) {
            foreach (get_object_vars($item->bind) as $key => $itemOfBind) {
                $resultPoint[Columns::BIND_KEY][$key] = (string) $itemOfBind['name'];
            }
        }
    }
}
