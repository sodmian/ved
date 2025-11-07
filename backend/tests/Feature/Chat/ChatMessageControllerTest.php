<?php

namespace Tests\Feature\Chat;

use App\Chat\Application\Exceptions\EntityNotFoundException;
use App\Chat\Application\Models\ChatMessages;
use App\Chat\Application\Models\ChatSubscribers;
use App\Chat\Application\Repositories\ChatRoomsRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ChatMessageControllerTest extends TestCase
{
    private ChatRoomsRepository $chatRoomsRepository;
    private array $messageStructure = [
        'id',
        'room' => [
            'id',
            'name',
            'visitedAt',
        ],
        'user' => [
            'id',
            'fullName',
            'shortName',
        ],
        'message',
        'isPinned',
        'createdAt',
        'updatedAt',
    ];

    public function setUp(): void
    {
        parent::setUp();

        $this->chatRoomsRepository = app(ChatRoomsRepository::class);
    }

    public function testCreateMessageByEntitySuccess(): void
    {
        $specId = $this->getRandomDtId();

        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->postJson(route('chat.messages.create'), [
                'message' => $this->faker->text,
                'entityName' => ChatRoomsRepository::ENTITY_DT,
                'entityId' => $specId,
            ]);

        $response->assertStatus(Response::HTTP_CREATED);
        $response->assertJsonStructure($this->messageStructure);

        $this->assertDatabaseHas('chat_messages', [
            'id' => $response->json('id'),
        ]);

        $this->assertDatabaseHas('chat_rooms', [
            'id' => $response->json('room.id'),
        ]);

        $this->assertDatabaseHas('chat_subscribers', [
            'user_id' => $response->json('user.id'),
            'room_id' => $response->json('room.id'),
        ]);

        $this->assertDatabaseMissing('chat_pinned_messages', [
            'id' => $response->json('id'),
            'user_id' => $response->json('user.id'),
        ]);
    }

    public function testCreateMessageByRoomIdSuccess(): void
    {
        $entity = DB::table('veda_dt')
            ->inRandomOrder()
            ->first();

        /** @var ChatRoomsRepository $chatRoomRepository */
        $chatRoomRepository = app(ChatRoomsRepository::class);

        $room = $chatRoomRepository->create(
            $chatRoomRepository->generateRoomNameForVedaDt(ChatRoomsRepository::ENTITY_DT, $entity->f_id),
            ChatRoomsRepository::ENTITY_DT,
            $entity->f_id
        );

        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->postJson(route('chat.messages.create'), [
                'message' => $this->faker->text,
                'roomId' => $room['id'],
            ]);

        $response->assertStatus(Response::HTTP_CREATED)
            ->assertJsonStructure($this->messageStructure);

        $this->assertDatabaseHas('chat_messages', [
            'id' => $response->json('id'),
        ]);

        $this->assertDatabaseHas('chat_rooms', [
            'id' => $response->json('room.id'),
        ]);

        $this->assertDatabaseHas('chat_subscribers', [
            'user_id' => $response->json('user.id'),
            'room_id' => $response->json('room.id'),
        ]);

        $this->assertDatabaseMissing('chat_pinned_messages', [
            'id' => $response->json('id'),
            'user_id' => $response->json('user.id'),
        ]);
    }

    /*
    public function testCreateWithUnknownAnrExististsRoom():void{

    }

    public function testCreateMessageUnauthorizedError(): void
    {
        $response = $this
            ->withHeaders(['Authorization' => 'zzz'])
            ->postJson(route('chat.messages.create'), [
                'message' => $this->faker->text,
                'entityName' => ChatRoomsRepository::ENTITY_SPEC,
                'entityId' => 1
            ]);

        $response->assertStatus(401);
    }
    */

    /**
     * @throws EntityNotFoundException
     */
    public function testGetAllMessagesSuccess(): void
    {
        $spec = DB::table('veda_specs')
            ->select('f_id as id')
            ->inRandomOrder()
            ->first();

        /** @var ChatRoomsRepository $roomRepository */
        $roomRepository = app(ChatRoomsRepository::class);

        $room = $roomRepository->create(
            $roomRepository->generateRoomNameForVedaDt(ChatRoomsRepository::ENTITY_DT, $spec->id),
            ChatRoomsRepository::ENTITY_DT,
            $spec->id,
        );

        (new ChatSubscribers)->create([
            'room_id' => $room['id'],
            'user_id' => $this->user->f_id,
            'visited_at' => now(),
        ]);

        $messages = ChatMessages::factory()
            ->create([
                'room_id' => $room['id'],
                'user_id' => $this->user->f_id,
            ]);

        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->getJson(
                route('chat.messages.all-by-room', [
                    'room_id' => $messages->first()->room_id,
                ])
            );

        $response->assertJsonStructure([
            'room' => [
                'id',
                'name',
                'visitedAt',
            ],
            'messages' => [
                '*' => [
                    'id',
                    'user' => [
                        'id',
                        'shortName',
                        'fullName',
                    ],
                    'message',
                    'isPinned',
                    'createdAt',
                    'updatedAt',
                ]
            ]
        ]);
    }

    /**
     * @throws EntityNotFoundException
     */
    public function testPinSuccess(): void
    {
        $spec = DB::table('veda_specs')
            ->inRandomOrder()
            ->first();

        $room = $this->chatRoomsRepository->create(
            $this->chatRoomsRepository->generateRoomNameForVedaDt(ChatRoomsRepository::ENTITY_DT, $spec->f_id),
            ChatRoomsRepository::ENTITY_DT,
            $spec->f_id,
        );

        $message = ChatMessages::factory()
            ->withUserId($this->user->f_id)
            ->withRoomId($room['id'])
            ->create();

        $token = $this->getBearerToken();

        $response = $this
            ->withHeaders(['Authorization' => $token])
            ->patchJson(route('chat.message.pin', $message->id));

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'id',
                'isPinned',
            ])
            ->assertJsonFragment([
                'id' => $message->id,
                'isPinned' => true,
            ]);

        $response = $this
            ->withHeaders(['Authorization' => $token])
            ->patchJson(route('chat.message.pin', $message->id));

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                'id',
                'isPinned',
            ])
            ->assertJsonFragment([
                'id' => $message->id,
                'isPinned' => false,
            ]);
    }

    public function testPinUnauthorizedError(): void
    {
        $response = $this
            ->patchJson(route('chat.message.pin', 1));

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testPinNotFoundError(): void
    {
        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->patchJson(route('chat.message.pin', 0));

        $response->assertStatus(Response::HTTP_NOT_FOUND);
    }

    /**
     * @throws EntityNotFoundException
     */
    function testGetUnseenMessagesSuccess(): void
    {
        $spec = DB::table('veda_specs')
            ->inRandomOrder()
            ->first();

        $room = $this->chatRoomsRepository->create(
            $this->chatRoomsRepository->generateRoomNameForVedaDt(ChatRoomsRepository::ENTITY_DT, $spec->f_id),
            ChatRoomsRepository::ENTITY_DT,
            $spec->f_id,
        );

        ChatSubscribers::create([
            'user_id' => $this->user->f_id,
            'room_id' => $room['id'],
            'visited_at' => Carbon::now()->subHour(),
        ]);

        // генерируем сообщения для случайных пользователей
        for ($i = 0; $i <= 10; $i++) {
            ChatMessages::factory()
                ->withUserId($this->getRandomUserId())
                ->withRoomId($room['id'])
                ->create();
        }

        // генерируем сообщения для текущего пользователя
        ChatMessages::factory()
            ->withUserId($this->user->f_id)
            ->withRoomId($room['id'])
            ->count(5)
            ->create();

        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->getJson(route('chat.message.unseen-messages', $room['id']));

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonStructure([
                '*' => [
                    'id',
                    'roomId',
                    'user' => [
                        'id',
                        'fullName',
                        'shortName',
                    ],
                    'message',
                    'isPinned',
                    'createdAt',
                    'updatedAt',
                ]
            ]);
    }

    public function testUnseenMessagesUnauthorizedError(): void
    {
        $response = $this
            ->withHeaders(['Authorization' => 'sdsdsd'])
            ->getJson(route('chat.message.unseen-messages', 1));

        $response->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function testUnseenMessagesNotFoundError(): void
    {
        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->getJson(route('chat.message.unseen-messages', 0));

        $response->assertStatus(Response::HTTP_NOT_FOUND);
    }
}
