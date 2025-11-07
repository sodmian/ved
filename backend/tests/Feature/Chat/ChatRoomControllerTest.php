<?php

namespace Tests\Feature\Chat;

use App\Chat\Application\Exceptions\EntityNotFoundException;
use App\Chat\Application\Models\ChatRooms;
use App\Chat\Application\Models\ChatSubscribers;
use App\Chat\Application\Repositories\ChatRoomsRepository;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ChatRoomControllerTest extends TestCase
{
    private readonly ChatRoomsRepository $chatRoomsRepository;

    public function setUp(): void
    {
        parent::setUp();

        $this->chatRoomsRepository = app(ChatRoomsRepository::class);
    }

    public function testGetAllRooms(): void
    {
        $rooms = ChatRooms::factory()
            ->count(10)
            ->create();

        $userId = $this->user->f_id;

        $expectRooms = [];

        foreach ($rooms as $room) {
            if ($room->id % 2) {
                $expectRooms[] = $room->id;
                ChatSubscribers::factory()
                    ->create([
                        'room_id' => $room->id,
                        'user_id' => $userId,
                    ]);
            }
        }

        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->getJson(route('chat.rooms.get-all-rooms'));

        $response->assertJsonStructure([
            '*' => [
                'id',
                'name',
                'lastMessageAt',
                'unseenMessageCount',
            ]
        ]);
    }

    public function testGetRoomSuccess(): void
    {
        $room = ChatRooms::factory()
            ->create();

        $userId = $this->user->f_id;

        ChatSubscribers::factory()
            ->create([
                'room_id' => $room->id,
                'user_id' => $userId,
            ]);

        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->getJson(route('chat.rooms.get-room', $room->id));

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'id',
                'name',
                'lastMessageAt',
                'unseenMessageCount',
            ]);
    }

    public function testGetRoomUnauthorizedError(): void
    {
        $response = $this->getJson(route('chat.rooms.get-room', 1));

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testGetRoomNotFoundError(): void
    {
        $room = ChatRooms::factory()
            ->create();

        $userId = $this->user->f_id;

        ChatSubscribers::factory()
            ->create([
                'room_id' => $room->id,
                'user_id' => $userId,
            ]);

        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->getJson(route('chat.rooms.get-room', ++$room->id));

        $response->assertStatus(Response::HTTP_NOT_FOUND);
    }

    /**
     * @throws EntityNotFoundException
     */
    public function testUpdateVisitedAtSuccess(): void
    {
        $specId = $this->getRandomSpecId();

        $room = $this->chatRoomsRepository->create(
            $this->chatRoomsRepository->generateRoomNameForVedaDt(ChatRoomsRepository::ENTITY_DT, $specId),
            ChatRoomsRepository::ENTITY_DT,
            $specId,
        );

        $beforeDate = now()->subDay();

        ChatSubscribers::create([
            'room_id' => $room['id'],
            'user_id' => $this->user->f_id,
            'visited_at' => $beforeDate,
        ]);

        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->patchJson(route('chat.rooms.update-visited-at', $room['id']));

        $itemUpdated = ChatSubscribers::query()
            ->where('room_id', $room['id'])
            ->where('user_id', $this->user->f_id)
            ->first();

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'roomId',
                'visitedAt'
            ]);
    }

    public function testUpdateVisitedAtUnauthorized(): void
    {
        $response = $this
            ->patchJson(route('chat.rooms.update-visited-at', 1));

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    /**
     * @throws EntityNotFoundException
     */
    public function testUpdateVisitedAtForbidden(): void
    {
        $specId = $this->getRandomDtId();

        $room = $this->chatRoomsRepository->create(
            $this->chatRoomsRepository->generateRoomNameForVedaDt(ChatRoomsRepository::ENTITY_DT, $specId),
            ChatRoomsRepository::ENTITY_DT,
            $specId,
        );

        $beforeDate = now()->subDay();

        ChatSubscribers::create([
            'room_id' => $room['id'],
            'user_id' => $this->user->f_id,
            'visited_at' => $beforeDate,
        ]);

        do {
            $user = $this->getRandomUser();
        } while (!$user || $user->f_id === $this->user->f_id);

        $token = $this->getBearerTokenForUser($user->f_login, $user->f_password);

        $response = $this
            ->withHeaders(['Authorization' => $token])
            ->patchJson(route('chat.rooms.update-visited-at', $room['id']));

        $response->assertStatus(Response::HTTP_FORBIDDEN);
    }

    public function testUpdateVisitedAtNotFound(): void
    {
        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->patchJson(route('chat.rooms.update-visited-at', 0));

        $response->assertStatus(Response::HTTP_NOT_FOUND);
    }
}
