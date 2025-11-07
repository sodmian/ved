<?php

declare(strict_types=1);

namespace App\Chat\Application\Repositories;

use App\Chat\Application\Exceptions\RoomNotFoundException;
use App\Chat\Application\Models\ChatRooms;
use App\Chat\Application\Models\ChatSubscribers;
use App\Chat\Application\Repositories\Traits\ChatRepositoryTrait;
use App\Chat\Domain\Repositories\ChatRoomsRepositoryInterface;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ChatRoomsRepository implements ChatRoomsRepositoryInterface
{
    use ChatRepositoryTrait;

    public function getById(int $id): array
    {
        return (new ChatRooms())->find($id)->toArray();
    }

    public function getByEntityNameAndId(string $name, int $id): array|bool
    {
        $room = ChatRooms::query()
            ->where('entity_name', '=', $name)
            ->where('entity_id', '=', $id)
            ->first();

        return $room ? $room->toArray() : false;
    }

    public function getRoomsWithDetails(int $userId, ?array $roomsId = null): array
    {
        return ChatSubscribers::query()
            ->join((new ChatRooms())->getTable(), 'chat_subscribers.room_id', '=', 'chat_rooms.id')
            ->when(null !== $roomsId, function ($query) use ($roomsId) {
                $query->whereIn('chat_subscribers.room_id', $roomsId);
            })
            ->get([
                'chat_rooms.id',
                $this->getRoomNameBasedOnEntityName(),
                DB::raw(
                    '(select max(created_at) from chat_messages where chat_messages.room_id = chat_subscribers.room_id) as last_message_at'
                ),
                DB::raw(
                    "(select count(*) from chat_messages where chat_messages.created_at > chat_subscribers.visited_at and chat_messages.room_id=chat_rooms.id and chat_subscribers.user_id = $userId) as unseen_messages"
                ),
            ])
            ->toArray();
    }

    public function getMyRoomsWithDetails(int $userId, ?array $roomsId = null): array
    {
        return ChatSubscribers::query()
            ->join((new ChatRooms())->getTable(), 'chat_subscribers.room_id', '=', 'chat_rooms.id')
            ->where('chat_subscribers.user_id', $userId)
            ->when(null !== $roomsId, function ($query) use ($roomsId) {
                $query->whereIn('chat_subscribers.room_id', $roomsId);
            })
            ->get([
                'chat_rooms.id',
                $this->getRoomNameBasedOnEntityName(),
                DB::raw(
                    '(select max(created_at) from chat_messages where chat_messages.room_id = chat_subscribers.room_id) as last_message_at'
                ),
                DB::raw(
                    '(select count(*) from chat_messages where chat_messages.created_at > chat_subscribers.visited_at and chat_messages.room_id=chat_rooms.id) as unseen_messages'
                ),
            ])
            ->toArray();
    }

    public function getRoomWithDetails(int $roomId, int $userId): array
    {
        $rooms = $this->getRoomsWithDetails($userId, [$roomId]);
        if (empty($rooms)) {
            throw new RoomNotFoundException($roomId);
        }

        return $rooms[0];
    }

    public function exists(int $roomId): bool
    {
        return ChatRooms::query()
            ->where('id', $roomId)
            ->exists();
    }

    public function create(
        string $entityName,
        int $entityId,
    ): array {
        $room = (new ChatRooms())
            ->create([
                'entity_name' => $entityName,
                'entity_id' => $entityId,
            ]);

        return $room->toArray();
    }

    /**
     * @throws \Exception
     */
    public function subscribe(
        int $userId,
        int $roomId,
    ): void {
        if (!UserLegacyEloquentModel::query()->where('f_id', $userId)->exists()) {
            throw new \Exception("User '{$userId}' does not exist");
        }

        if (!ChatRooms::query()->where('id', $roomId)->exists()) {
            throw new RoomNotFoundException($roomId);
        }

        // Если пользователь не подписан ранее
        if (!$this->hasSubscribed($userId, $roomId)) {
            // Подписываем
            (new ChatSubscribers())->create([
                'user_id' => $userId,
                'room_id' => $roomId,
                'visited_at' => now()->format('Y-m-d H:i:s.v'),
            ]);
        }
    }

    // Отписка пользователя от комнаты
    public function unsubscribe(
        int $userId,
        int $roomId
    ): void {
        ChatSubscribers::query()
            ->where('user_id', $userId)
            ->where('room_id', $roomId)
            ->delete();
    }

    // Проверка на подписанность пользователя на комнату
    public function hasSubscribed(int $userId, int $roomId): bool
    {
        return ChatSubscribers::query()
            ->where('user_id', $userId)
            ->where('room_id', $roomId)
            ->exists();
    }

    public function updateLastVisit(int $userId, int $roomId, ?Carbon $visitedAt = null): array
    {
        $item = ChatSubscribers::query()
            ->where('user_id', $userId)
            ->where('room_id', $roomId)
            ->first();

        $item->visited_at = ($visitedAt ?? now())->format('Y-m-d H:i:s.v');
        $item->save();

        return $item->toArray();
    }

    public function getLastVisitAt(int $userId, int $roomId): Carbon
    {
        return ChatSubscribers::query()
            ->where('user_id', $userId)
            ->where('room_id', $roomId)
            ->value('visited_at');
    }
}
