<?php

namespace App\PivotTable\Application\Repositories\Services;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;

final class QueryCreationService
{
    public readonly Builder $builder;

    public function __construct(
        public readonly Connection $connection,
        public readonly string $table,
        public readonly string $as = ''
    ) {
        $this->builder = $this->connection->table($this->table, $this->as);
    }

    public function addSelectionStatement(string $format, array $data, array $schema): void
    {
        QuerySelectionStatementService::add($this, $format, $data, $schema);
    }

    public function addSelectionStatementAsJsonObject(string $format, array $data, array $schema): void
    {
        QuerySelectionStatementService::addASJsonObject($this, $format, $data, $schema);
    }

    public function addSelectionStatementRaw(string $expression): void
    {
        QuerySelectionStatementService::addRaw($this, $expression);
    }

    public function addSelectionStatementSub(QueryCreationService $service, string $as): void
    {
        QuerySelectionStatementService::addSub($this, $service, $as);
    }

    public function addCondition(array $data, array $schema): void
    {
        QueryConditionService::add($this, $data, $schema);
    }

    public function addConditionFromFilter(array $data, array $schema): void
    {
        QueryFilterService::add($this, $data, $schema);
    }

    public function addGroup(array $data, array $schema): void
    {
        QueryGroupService::add($this, $data, $schema);
    }

    public function addUnion(Builder $query): void
    {
        QueryUnionService::add($this, $query);
    }

    public function execute(): array
    {
        return QueryExecutionService::execute($this);
    }
}
