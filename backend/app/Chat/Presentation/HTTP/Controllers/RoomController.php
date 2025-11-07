<?php

declare(strict_types=1);

namespace App\Chat\Presentation\HTTP\Controllers;

use App\Chat\Application\Exceptions\RoomNotFoundException;
use App\Chat\Application\Repositories\ChatRoomsRepository;
use App\Chat\Presentation\HTTP\Resources\ChatRoomResource;
use App\Common\Infrastructure\Laravel\Controller;
use App\Common\Presentation\HTTP\Responses\ResponseJson;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class RoomController extends Controller
{
    private readonly UserLegacyEloquentModel $user;

    public function __construct(
        private readonly ChatRoomsRepository $chatRoomsRepository,
    ) {
        if (auth()->guest()) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        /** @var UserLegacyEloquentModel $user */
        $user = auth()->user();
        $this->user = $user;
    }

    // https://vanrijst.atlassian.net/browse/NEXT-423
    public function getRooms(): ResourceCollection
    {
        ChatRoomResource::withoutWrapping();

        return ChatRoomResource::collection(
            $this->chatRoomsRepository->getMyRoomsWithDetails(auth()->id())
        );
    }

    public function getRoom(int $roomId): JsonResponse|ChatRoomResource
    {
        try {
            $room = $this->chatRoomsRepository->getRoomWithDetails($roomId, auth()->id());
        } catch (RoomNotFoundException) {
            return ResponseJson::notFound("Room with ID: $roomId not found");
        }

        ChatRoomResource::withoutWrapping();

        return ChatRoomResource::make($room);
    }

    // https://vanrijst.atlassian.net/browse/NEXT-428
    public function updateVisitedAt(int $roomId): JsonResponse
    {
        if (!$this->chatRoomsRepository->exists($roomId)) {
            return ResponseJson::notFound("Room ID: $roomId not found");
        }

        if (!$this->chatRoomsRepository->hasSubscribed(auth()->id(), $roomId)) {
            return ResponseJson::forbidden();
        }

        $item = $this->chatRoomsRepository->updateLastVisit(
            $this->user->f_id,
            $roomId
        );

        return ResponseJson::ok([
            'roomId' => $item['room_id'],
            'visitedAt' => $item['visited_at'],
        ]);
    }
}
