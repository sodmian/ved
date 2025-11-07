<?php

declare(strict_types=1);

namespace App\Chat\Presentation\HTTP\Controllers;

use App\Chat\Application\Exceptions\CreateMessageException;
use App\Chat\Application\Models\ChatSubscribers;
use App\Chat\Application\Repositories\ChatMessagesRepository;
use App\Chat\Application\Repositories\ChatRoomsRepository;
use App\Chat\Presentation\HTTP\Requests\MessageCreateRequest;
use App\Chat\Presentation\HTTP\Resources\ChatMessageResource;
use App\Chat\Presentation\HTTP\Resources\ChatUnseenMessageResource;
use App\Chat\Presentation\HTTP\Resources\ChatUserResource;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class MessageController extends Controller
{
    private UserLegacyEloquentModel $user;

    public function __construct(
        private readonly ChatRoomsRepository $chatRoomsRepository,
        private readonly ChatMessagesRepository $chatMessagesRepository,
    ) {
        if (auth()->guest()) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        /** @var UserLegacyEloquentModel $user */
        $user = auth()->user();
        $this->user = $user;
    }

    // https://vanrijst.atlassian.net/browse/NEXT-424
    public function getAllMessagesByRoom(int $roomId): JsonResponse
    {
        $room = $this->chatRoomsRepository->getById($roomId);

        $room['visited_at'] = null;

        if (
            $visitedAt = ChatSubscribers::query()
                ->where('room_id', $room['id'])
                ->where('user_id', auth()->id())
                ->value('visited_at')
        ) {
            $room['visited_at'] = $visitedAt;
        }

        $messages = $this->chatMessagesRepository->getByRoomId($roomId, $this->user->f_id);

        return ResponseJson::ok(
            [
                'room' => [
                    'id' => $room['id'],
                    'visitedAt' => $room['visited_at'],
                ],
                'messages' => ChatMessageResource::collection($messages),
                'mentionedUsers' => array_map(
                    fn ($item) => ChatUserResource::make($item['user']),
                    $this->chatMessagesRepository->getMentionedUsers(array_map(fn ($v) => $v['id'], $messages))
                ),
            ]
        );
    }

    // https://vanrijst.atlassian.net/browse/NEXT-427

    /**
     * @throws CreateMessageException
     */
    public function create(MessageCreateRequest $request): JsonResponse
    {
        $dto = $request->getDto();
        if (!$dto->roomId) {
            $room = $this->chatRoomsRepository->getByEntityNameAndId(
                $dto->entityName,
                $dto->entityId
            );

            if ($room) {
                $dto->roomId = $room['id'];
            }
        }

        $message = $dto->roomId
            ? $this->chatMessagesRepository
                ->createByRoomId(
                    $dto->message,
                    auth()->id(),
                    $dto->roomId
                )
            : $this->chatMessagesRepository
                ->createByEntity(
                    $dto->message,
                    auth()->id(),
                    $dto->entityName,
                    $dto->entityId
                );

        $room = $this->chatRoomsRepository->getById($message['room_id']);
        $message['user'] = auth()->user()->toArray();
        $message['room'] = $room;
        $message['room']['visited_at'] = $this->chatRoomsRepository->getLastVisitAt(auth()->id(), $room['id']);

        return ResponseJson::created(
            [
                ...ChatMessageResource::make($message)->toArray($request),
                'mentionedUsers' => array_map(
                    fn ($item) => ChatUserResource::make($item['user']),
                    $this->chatMessagesRepository->getMentionedUsers([$message['id']])
                ),
            ]
        );
    }

    // https://vanrijst.atlassian.net/browse/NEXT-426
    public function pin(int $messageId): JsonResponse
    {
        $message = $this->chatMessagesRepository->findById($messageId);

        if (!$message) {
            return ResponseJson::notFound("Message ID: $messageId not found");
        }

        return ResponseJson::ok([
            'id' => $messageId,
            'isPinned' => $this->chatMessagesRepository->switchPin($messageId, auth()->id()),
        ]);
    }

    public function getUnseenMessages(int $roomId): JsonResponse
    {
        if (!$this->chatRoomsRepository->exists($roomId)) {
            return ResponseJson::notFound('Room ID: '.$roomId.' not found');
        }

        $messages = $this->chatMessagesRepository->getUnseenByRoomId(
            $roomId,
            auth()->id(),
        );

        ChatUnseenMessageResource::withoutWrapping();

        return ResponseJson::ok(
            [
                'messages' => ChatUnseenMessageResource::collection($messages),
                'mentionedUsers' => array_map(
                    fn ($item) => ChatUserResource::make($item['user']),
                    $this->chatMessagesRepository->getMentionedUsers(array_map(fn ($v) => $v['id'], $messages))
                ),
            ]
        );
    }
}
