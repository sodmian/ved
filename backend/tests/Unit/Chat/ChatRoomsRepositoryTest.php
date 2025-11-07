<?php

declare(strict_types=1);

namespace Chat;

use App\Chat\Application\Exceptions\EntityNotFoundException;
use App\Chat\Application\Models\ChatRooms;
use App\Chat\Application\Models\ChatSubscribers;
use App\Chat\Application\Repositories\ChatRoomsRepository;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChatRoomsRepositoryTest extends TestCase
{
    private readonly ChatRoomsRepository $chatRoomsRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->chatRoomsRepository = app(ChatRoomsRepository::class);
    }

    /**
     * @throws EntityNotFoundException
     */
    public function testCreateSuccess(): void
    {
        $specId = $this->getRandomDtId();

        $room = $this->chatRoomsRepository->create(
            $this->chatRoomsRepository->generateRoomNameForVedaDt(ChatRoomsRepository::ENTITY_DT, $specId),
            ChatRoomsRepository::ENTITY_DT,
            $specId,
        );

        $this->assertDatabaseHas('chat_rooms', $room);
    }

    public function testCreateFail(): void
    {
        $this->expectException(EntityNotFoundException::class);

        $this->chatRoomsRepository->create(
            $this->chatRoomsRepository->generateRoomNameForVedaDt(ChatRoomsRepository::ENTITY_DT, 0),
            ChatRoomsRepository::ENTITY_DT,
            0,
        );
    }

    public function testGetRoomsForUserSuccess(): void
    {
        $rooms = ChatRooms::factory()
            ->count(10)
            ->create();

        $userId = $this->getRandomUserId();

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

        $userRooms = $this->chatRoomsRepository->getRoomsWithDetails($this->user->f_id, $expectRooms);
        foreach ($userRooms as $userRoom) {
            $findRoomsId[] = $userRoom['id'];
        }

        foreach ($findRoomsId as $findRoomId) {
            if (!in_array($findRoomId, $expectRooms)) {
                $this->fail();
            }
        }

        $this->assertTrue(true);
    }

    /**
     * @throws EntityNotFoundException
     */
    public function testUpdateLastVisitSuccess(): void
    {
        $specId = $this->getRandomDtId();

        $room = $this->chatRoomsRepository->create(
            $this->chatRoomsRepository->generateRoomNameForVedaDt(ChatRoomsRepository::ENTITY_DT, $specId),
            ChatRoomsRepository::ENTITY_DT,
            $specId,
        );

        $beforeDate = now()->subDay();

        $itemCreated = ChatSubscribers::create([
            'room_id' => $room['id'],
            'user_id' => $this->user->f_id,
            'visited_at' => $beforeDate,
        ]);

        $this->chatRoomsRepository->updateLastVisit(
            $this->user->f_id,
            $room['id']
        );

        $itemUpdated = ChatSubscribers::query()
            ->where('room_id', $room['id'])
            ->where('user_id', $this->user->f_id)
            ->first();

        $this->assertNotEquals($itemCreated->visited_at, $itemUpdated->visited_at);
    }
}
