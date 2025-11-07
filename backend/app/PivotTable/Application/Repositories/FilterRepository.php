<?php

namespace App\PivotTable\Application\Repositories;

use App\PivotTable\Application\Repositories\Services\QueryCreationService;
use App\PivotTable\Domain\Repositories\FilterRepositoryInterface;

final class FilterRepository implements FilterRepositoryInterface
{
    public function handle($connection, $service, $filterDTO): array
    {
        try {
            ['table' => $table, 'schema' => $schema] = $service->collect();
            $data = $filterDTO->data ?? [];

            return $this->createQuery(new QueryCreationService($connection, $table), $data, $schema)->execute();
        } catch (\Exception) {
            throw new \DomainException('An error occurred while requesting data for the filter');
        }
    }

    private function createQuery(QueryCreationService $service, array $data, array $schema): QueryCreationService
    {
        foreach ($data as $index => $item) {
            if ($index > 0) {
                $this->addQueryItemUsingConditionsOfPrevDataItems(
                    $service,
                    new QueryCreationService($service->connection, $service->table),
                    array_slice($data, 0, $index),
                    $item,
                    $schema
                );
            } else {
                $this->addQueryItem($service, $item, $schema);
            }
        }

        return $service;
    }

    private function addQueryItem(QueryCreationService $service, array $data, array $schema)
    {
        ['column' => $column] = $data;
        $format = "CONCAT('[', GROUP_CONCAT(DISTINCT JSON_QUOTE(CAST(%s AS CHAR))), ']') AS $column";

        $service->addSelectionStatement($format, ['column' => $column], $schema);
    }

    private function addQueryItemUsingConditionsOfPrevDataItems(
        QueryCreationService $service,
        QueryCreationService $subService,
        array $prevData,
        array $data,
        array $schema
    ) {
        $this->addQueryItem($subService, $data, $schema);

        foreach ($prevData as $item) {
            $subService->addConditionFromFilter($item, $schema);
        }

        $service->addSelectionStatementSub($subService, $data['column']);
    }
}
