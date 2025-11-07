<?php

declare(strict_types=1);

namespace App\Chat\Domain\Repositories;

use Carbon\Carbon;

interface ChatRoomsRepositoryInterface
{
    public function getById(int $id): array;

    public function getRoomsWithDetails(int $userId, ?array $roomsId = null): array;

    public function getRoomWithDetails(int $roomsId, int $userId): array;

    public function getMyRoomsWithDetails(int $userId, ?array $roomsId = null): array;

    public function exists(int $roomId);

    public function create(
        string $entityName,
        int $entityId,
    ): array;

    public function subscribe(
        int $userId,
        int $roomId,
    ): void;

    public function unsubscribe(
        int $userId,
        int $roomId,
    ): void;

    public function hasSubscribed(int $userId, int $roomId): bool;

    public function updateLastVisit(int $userId, int $roomId, ?Carbon $visitedAt = null): array;
}
