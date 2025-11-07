<?php

namespace App\Chat\Application\Services;

use App\Chat\Application\Repositories\ChatMessagesRepository;
use App\Chat\Presentation\HTTP\Resources\ChatUserResource;

class ChatMergeService
{
    public function __construct(private ChatMessagesRepository $chatMessagesRepository)
    {
    }

    /**
     * @param array{entityId: string, entityName: string, roomName: string, roomNamePrefix?: string} $dataKeyProvider
     */
    public function merge(int $userId, array $data, array $dataKeyProvider): array
    {
        try {
            $ids = null;
            foreach ($data as $item) {
                $ids[] = $item->{$dataKeyProvider['entityId']};
            }

            $pinnedMessages = \collect(
                $this->chatMessagesRepository->getPinnedMessagesByEntityTypesForUser(
                    $userId,
                    $dataKeyProvider['entityName'],
                    $ids
                )
            );

            $lastMessages = \collect(
                $this->chatMessagesRepository->getLastMessagesByEntityTypes(
                    $dataKeyProvider['entityName'],
                    $ids,
                    array_values($pinnedMessages->pluck('room_id')->toArray())
                )
            );

            $messages = $pinnedMessages->merge($lastMessages);

            $unseenMessagesCount = $this->chatMessagesRepository->getUnseenMessagesCountForUser($userId);

            foreach ($unseenMessagesCount as $unseenMessage) {
                $unseenCountsByRooms[$unseenMessage['room_id']] = $unseenMessage['unseen_message_count'];
            }

            foreach ($data as $item) {
                $roomName = ($dataKeyProvider['roomNamePrefix'] ?? '').$item->{$dataKeyProvider['roomName']};

                $chat = [
                    'messages' => [],
                    'roomId' => 0,
                    'roomName' => $roomName,
                    'entityName' => $dataKeyProvider['entityName'],
                    'entityId' => $item->{$dataKeyProvider['entityId']},
                    'unseenMessageCount' => 0,
                    'mentionedUsers' => [],
                ];

                $messagesForEntity = $messages->where('entity_id', $item->{$dataKeyProvider['entityId']});

                $messages->forget($messagesForEntity->keys());

                if ($messagesForEntity->count() > 0) {
                    $room = $messagesForEntity->first();

                    $chat = [
                        'roomId' => $room['room_id'],
                        'roomName' => $room['room_name'],
                        'entityName' => $room['entity_name'],
                        'entityId' => $room['entity_id'],
                        'unseenMessageCount' => $unseenCountsByRooms[$room['room_id']] ?? 0,
                    ];

                    $messagesForEntity->transform(function ($item) {
                        $item['f_id'] = $item['user_id'];
                        $item['user'] = ChatUserResource::make($item)->resolve();
                        unset(
                            $item['user_id'],
                            $item['f_id'],
                            $item['f_name1'],
                            $item['f_name2'],
                            $item['f_name3'],
                            $item['email'],
                            $item['room_name'],
                            $item['room_id'],
                            $item['entity_name'],
                            $item['entity_id'],
                            $item['is_subscribed'],
                        );

                        return $item;
                    });
                    $chat['messages'] = \collect();
                    foreach ($messagesForEntity as $message) {
                        $chat['messages']->push($message);
                    }

                    $chat['mentionedUsers'] = array_map(
                        fn ($item) => ChatUserResource::make($item['user']),
                        $this->chatMessagesRepository->getMentionedUsers(
                            array_map(fn ($v) => $v['id'], $messagesForEntity->toArray())
                        )
                    );
                }

                $item->chat = $chat;
            }

            return $data;
        } catch (\Exception) {
            return $data;
        }
    }
}
