<?php

namespace App\PivotTable\Application\Repositories\Services;

use App\PivotTable\Domain\Model\ValueObjects\Preset\Table;
use Illuminate\Database\Connection;

final class TableCreationService
{
    public static function createIfNotExists(Connection $connection, Table $table): void
    {
        try {
            if (!self::exists($connection, $table)) {
                $connection->unprepared(
                    file_get_contents(base_path("app/PivotTable/Infrastructure/SQL/$table.sql"))
                );
            }
        } catch (\Exception) {
            $errorMessage = 'The table associated with the current query could not be created in the database';
            throw new \DomainException($errorMessage);
        }
    }

    private static function exists(Connection $connection, string $table): bool
    {
        return (bool) $connection->scalar("SHOW TABLES LIKE '$table'");
    }
}
