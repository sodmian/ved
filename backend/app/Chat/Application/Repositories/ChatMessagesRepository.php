<?php

declare(strict_types=1);

namespace App\Chat\Application\Repositories;

use App\Chat\Application\Exceptions\CreateMessageException;
use App\Chat\Application\Models\ChatMentionedUsersInMessages;
use App\Chat\Application\Models\ChatMessages;
use App\Chat\Application\Models\ChatPinnedMessages;
use App\Chat\Application\Models\ChatSubscribers;
use App\Chat\Application\Repositories\Traits\ChatRepositoryTrait;
use App\Chat\Domain\Repositories\ChatMessagesRepositoryInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ChatMessagesRepository implements ChatMessagesRepositoryInterface
{
    use ChatRepositoryTrait;

    public function __construct(
        private ChatRoomsRepository $chatRoomsRepository,
    ) {
    }

    public function findById(int $messageId): array|bool
    {
        $message = ChatMessages::find($messageId);
        if ($message) {
            return $message->toArray();
        } else {
            return false;
        }
    }

    public function getByRoomId(
        int $roomId,
        int $userId,
    ): array {
        $messagesTable = (new ChatMessages())->getTable();
        $pinnedTable = (new ChatPinnedMessages())->getTable();
        $data = ChatMessages::query()
            ->leftJoin($pinnedTable, function ($join) use ($messagesTable, $pinnedTable, $userId) {
                $join->on("$pinnedTable.message_id", '=', "$messagesTable.id")
                    ->on("$pinnedTable.user_id", '=', DB::raw($userId));
            })
            ->with('user')
            ->where('room_id', $roomId)
            ->select([
                'id' => "$messagesTable.id",
                'room_id' => "$messagesTable.room_id",
                'user_id' => "$messagesTable.user_id",
                'message' => "$messagesTable.message",
                'created_at' => "$messagesTable.created_at",
                'updated_at' => "$messagesTable.updated_at",
                'pinned' => DB::raw("if($pinnedTable.id,true,false) as pinned"),
            ])
            ->get();

        return $data->toArray();
    }

    public function getMentionedUsers(array $ids): array
    {
        return ChatMentionedUsersInMessages::query()
            ->with('user')
            ->whereIn('message_id', $ids)
            ->get()
            ->toArray();
    }

    public function getUnseenByRoomId(
        int $roomId,
        int $userId,
    ): array {
        $visitedAt = ChatSubscribers::query()
            ->where('room_id', $roomId)
            ->where('user_id', $userId)
            ->value('visited_at');

        $messagesTable = (new ChatMessages())->getTable();
        $pinnedTable = (new ChatPinnedMessages())->getTable();

        return ChatMessages::query()
            ->leftJoin($pinnedTable, function ($join) use ($messagesTable, $pinnedTable) {
                $join->on("$messagesTable.id", '=', "$pinnedTable.message_id")
                    ->on("$messagesTable.user_id", '=', "$pinnedTable.user_id");
            })
            ->where("$messagesTable.room_id", $roomId)
            ->when($visitedAt, function ($query) use ($messagesTable, $visitedAt) {
                $query->where("$messagesTable.created_at", '>', $visitedAt);
            })
            ->where("$messagesTable.user_id", '!=', $userId)
            ->with('user')
            ->get([
                (new ChatMessages())->getTable().'.*',
                DB::raw("if($pinnedTable.id is not null, true, false) as pinned"),
            ])
            ->toArray();
    }

    public function getUnseenMessagesCountForUser(int $userId): array
    {
        return ChatMessages::query()
            ->join('chat_subscribers', function ($join) use ($userId) {
                $join->on('chat_subscribers.user_id', '=', DB::raw($userId))
                    ->on('chat_subscribers.room_id', '=', 'chat_messages.room_id');
            })
            ->whereColumn('chat_subscribers.visited_at', '<', 'chat_messages.created_at')
            ->groupBy('chat_messages.room_id')
            ->select([
                DB::raw('count(*) as unseen_message_count'),
                'chat_messages.room_id',
            ])
            ->get()->toArray();
    }

    /**
     * @throws CreateMessageException
     */
    public function createByRoomId(
        string $message,
        int $userId,
        int $roomId,
    ): array {
        // Проверяем что существует комната по айдишнику
        if ($roomId && !$this->chatRoomsRepository->exists($roomId)) {
            throw new CreateMessageException("Room ID: $roomId does not exist");
        }

        // Открываем транзакцию
        DB::beginTransaction();

        try {
            // Создаем сообщение
            $message = $this->createMessage($message, $roomId, $userId);

            // Подписываем пользователя на комнату
            $this->chatRoomsRepository->subscribe($userId, $roomId);

            // Обновляем дату и время последней активности пользователе в комнате
            $this->chatRoomsRepository->updateLastVisit($userId, $roomId);
        } catch (\Throwable $e) {
            // Что-то пошло не так. Откатываем транзакцию
            DB::rollBack();

            // Выбрасываем исключение с ошибкой
            throw new CreateMessageException($e->getMessage());
        }

        // Комитим транзакцию
        DB::commit();

        $message->pinned = false;

        // Возвращаем сообщение в виде массива
        return $message->toArray();
    }

    /**
     * @throws CreateMessageException
     */
    public function createByEntity(
        string $message,
        int $userId,
        string $entityName,
        int $entityId,
    ): array {
        // Открываем транзакцию
        DB::beginTransaction();

        try {
            // Создаем комнату
            $room = $this->chatRoomsRepository->create($entityName, $entityId);

            // Создаем сообщение
            $message = $this->createMessage($message, $room['id'], $userId);

            // Подписываем пользователя на комнату
            $this->chatRoomsRepository->subscribe($userId, $room['id']);
        } catch (\Throwable $e) {
            // Что-то пошло не так. Откатываем транзакцию
            DB::rollBack();

            // Выбрасываем исключение с ошибкой
            throw new CreateMessageException($e->getMessage());
        }

        // Комитим транзакцию
        DB::commit();

        $message->pinned = false;

        // Возвращаем сообщение в виде массива
        return $message->toArray();
    }

    public function update(
        int $chatMessageId,
        string $message
    ): void {
        ChatMessages::query()
            ->where('id', $chatMessageId)
            ->update(['message' => $message]);
    }

    public function delete(
        int $chatMessageId
    ): void {
        ChatMessages::query()
            ->where('id', $chatMessageId)
            ->delete();
    }

    public function exists(
        int $chatMessageId,
        int $userId
    ): bool {
        return ChatMessages::query()
            ->where('id', $chatMessageId)
            ->where('user_id', $userId)
            ->exists();
    }

    public function isPinned(
        int $chatMessageId,
        int $userId,
    ): bool {
        return ChatPinnedMessages::query()
            ->where('message_id', $chatMessageId)
            ->where('user_id', $userId)
            ->exists();
    }

    public function switchPin(
        int $chatMessageId,
        int $userId,
    ): bool {
        if ($this->isPinned($chatMessageId, $userId)) {
            ChatPinnedMessages::query()
                ->where('message_id', $chatMessageId)
                ->where('user_id', $userId)
                ->delete();

            return false;
        }

        ChatPinnedMessages::create([
            'message_id' => $chatMessageId,
            'user_id' => $userId,
        ]);

        return true;
    }

    private function createMessage(
        string $message,
        int $roomId,
        int $userId
    ): ChatMessages {
        preg_match_all('/@\{(\d+)\}/', $message, $matches);

        $mentionedUserIds = collect(array_map('intval', $matches[1] ?? []));

        $message = (new ChatMessages())->create([
            'message' => $message,
            'room_id' => $roomId,
            'user_id' => $userId,
        ]);

        $mentionedUserIds->each(function ($id) use ($message, $roomId) {
            (new ChatMentionedUsersInMessages())->create([
                'message_id' => $message['id'],
                'user_id' => $id,
            ]);

            if (!$this->chatRoomsRepository->hasSubscribed($id, $roomId)) {
                $this->chatRoomsRepository->subscribe($id, $roomId);

                $this->chatRoomsRepository->updateLastVisit(
                    $id,
                    $roomId,
                    Carbon::parse($message['created_at'])->subSecond()
                );
            }
        });

        ChatSubscribers::query()
            ->where('room_id', $roomId)
            ->where('user_id', $userId)
            ->update(['visited_at' => now()]);

        return $message;
    }

    public function getPinnedMessagesByEntityTypesForUser(
        int $userId,
        string $entityName,
        ?array $entityIds = null
    ): array {
        return ChatMessages::query()
            ->join('chat_pinned_messages', 'chat_messages.id', '=', 'chat_pinned_messages.message_id')
            ->join('chat_rooms', function ($join) use ($entityName, $entityIds) {
                $join->on('chat_rooms.id', '=', 'chat_messages.room_id')
                    ->where('chat_rooms.entity_name', $entityName)
                    ->when(null !== $entityIds, function ($query) use ($entityIds) {
                        $query->whereIn('chat_rooms.entity_id', $entityIds);
                    });
            })
            ->join('veda_users', 'veda_users.f_id', '=', 'chat_messages.user_id')
            ->leftJoin('chat_subscribers', function ($join) {
                $join->on('chat_subscribers.room_id', '=', 'chat_messages.room_id')
                    ->on('chat_subscribers.user_id', '=', 'chat_messages.user_id');
            })
            ->where('chat_pinned_messages.user_id', $userId)
            ->select([
                'chat_messages.id',
                'chat_messages.message',
                'chat_messages.user_id',
                'veda_users.f_name1',
                'veda_users.f_name2',
                'veda_users.f_name3',
                'veda_users.f_login as email',
                'chat_messages.created_at as createdAt',
                'chat_messages.updated_at as updatedAt',
                $this->getRoomNameBasedOnEntityName('room_name'),
                'chat_rooms.id as room_id',
                'chat_rooms.entity_name as entity_name',
                'chat_rooms.entity_id as entity_id',
            ])
            ->get()
            ->toArray();
    }

    public function getLastMessagesByEntityTypes(
        string $entityName,
        ?array $entityIds = null,
        ?array $exceptRoomIds = null
    ): array {
        return ChatMessages::query()
            ->join('chat_rooms', function ($join) use ($entityName, $entityIds, $exceptRoomIds) {
                $join->on('chat_rooms.id', '=', 'chat_messages.room_id')
                    ->where('chat_rooms.entity_name', $entityName)
                    ->when(null !== $entityIds, function ($query) use ($entityIds) {
                        $query->whereIn('chat_rooms.entity_id', $entityIds);
                    })
                ->when(null !== $exceptRoomIds, function ($query) use ($exceptRoomIds) {
                    $query->whereNotIn('chat_rooms.id', $exceptRoomIds);
                });
            })
            ->join('veda_users', 'veda_users.f_id', '=', 'chat_messages.user_id')
            ->leftJoin('chat_subscribers', function ($join) {
                $join->on('chat_subscribers.room_id', '=', 'chat_messages.room_id')
                    ->on('chat_subscribers.user_id', '=', 'chat_messages.user_id');
            })
            // inner join (select room_id, max(chat_messages.id) as mid from chat_messages group by room_id) msg on msg.mid=chat_messages.id
            ->join(
                DB::raw('('.DB::table('chat_messages')
                    ->select(['room_id', DB::raw('max(id) as mid')])
                ->groupBy('room_id')->toRawSql().') as msg'),
                'msg.mid',
                '=',
                'chat_messages.id'
            )
            ->select([
                'chat_messages.id as id',
                'chat_messages.message',
                'chat_messages.user_id',
                'veda_users.f_name1',
                'veda_users.f_name2',
                'veda_users.f_name3',
                'veda_users.f_login as email',
                'chat_messages.created_at as createdAt',
                'chat_messages.updated_at as updatedAt',
                $this->getRoomNameBasedOnEntityName('room_name'),
                'chat_rooms.id as room_id',
                'chat_rooms.entity_name as entity_name',
                'chat_rooms.entity_id as entity_id',
            ])
            ->groupBy('chat_messages.room_id')
            ->get()
            ->toArray();
    }
}
