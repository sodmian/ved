<?php

declare(strict_types=1);

namespace App\Chat\Domain\Repositories;

interface ChatMessagesRepositoryInterface
{
    public function findById(int $messageId): array|bool;

    public function getByRoomId(
        int $roomId,
        int $userId,
    ): array;

    public function getMentionedUsers(array $ids): array;

    public function getUnseenByRoomId(
        int $roomId,
        int $userId,
    ): array;

    public function createByRoomId(
        string $message,
        int $userId,
        int $roomId,
    ): array;

    public function createByEntity(
        string $message,
        int $userId,
        string $entityName,
        int $entityId,
    ): array;

    public function update(
        int $chatMessageId,
        string $message
    ): void;

    public function delete(
        int $chatMessageId
    ): void;

    public function switchPin(
        int $chatMessageId,
        int $userId,
    ): bool;

    public function exists(int $chatMessageId, int $userId): bool;

    public function isPinned(
        int $chatMessageId,
        int $userId,
    ): bool;
}
