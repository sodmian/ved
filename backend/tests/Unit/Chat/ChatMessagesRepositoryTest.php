<?php

declare(strict_types=1);

namespace Chat;

use App\Chat\Application\Exceptions\CreateMessageException;
use App\Chat\Application\Exceptions\EntityNotFoundException;
use App\Chat\Application\Models\ChatMessages;
use App\Chat\Application\Models\ChatSubscribers;
use App\Chat\Application\Repositories\ChatMessagesRepository;
use App\Chat\Application\Repositories\ChatRoomsRepository;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChatMessagesRepositoryTest extends TestCase
{
    private readonly ChatMessagesRepository $chatMessagesRepository;
    private readonly ChatRoomsRepository $chatRoomsRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->chatMessagesRepository = app(ChatMessagesRepository::class);
        $this->chatRoomsRepository = app(ChatRoomsRepository::class);

        $this->user = UserLegacyEloquentModel::factory()->create();
    }

    /**
     * @throws CreateMessageException
     */
    public function testCreateMessageByEntitySuccess(): void
    {
        $spec = DB::table('veda_specs')
            ->inRandomOrder()
            ->first();

        $user = UserLegacyEloquentModel::factory()->create();

        $message = $this->chatMessagesRepository->createByEntity(
            $this->faker->text,
            $user->f_id,
            ChatRoomsRepository::ENTITY_DT,
            $spec->f_id,
        );

        $this->assertDatabaseHas('chat_messages', ['id' => $message['id']]);
        $this->assertDatabaseHas('chat_rooms', ['id' => $message['room_id']]);
        $this->assertDatabaseHas('chat_subscribers', [
            'user_id' => $user->f_id,
            'room_id' => $message['room_id']
        ]);
    }

    /**
     * @throws EntityNotFoundException
     * @throws CreateMessageException
     */
    public function testCreateMessageByRoomIdSuccess(): void
    {
        $spec = DB::table('veda_specs')
            ->inRandomOrder()
            ->first();

        $roomName = $this->chatRoomsRepository->generateRoomNameForVedaDt(
            ChatRoomsRepository::ENTITY_DT,
            $spec->f_id
        );

        $room = $this->chatRoomsRepository->create(
            $roomName,
            ChatRoomsRepository::ENTITY_DT,
            $spec->f_id,
        );

        $user = UserLegacyEloquentModel::factory()->create();

        $message = $this->chatMessagesRepository->createByRoomId(
            $this->faker->text,
            $user->f_id,
            $room['id'],
        );

        $this->assertDatabaseHas('chat_messages', ['id' => $message['id']]);
    }

    /**
     * @throws CreateMessageException
     */
    public function testCreateMessageByEntityCreateMessageException(): void
    {
        $this->expectException(CreateMessageException::class);
        $this->expectExceptionMessage('Entity veda_specs with ID: 0 not found');

        $this->chatMessagesRepository->createByEntity(
            $this->faker->text,
            -1,
            ChatRoomsRepository::ENTITY_DT,
            0
        );
    }

    /**
     * @throws EntityNotFoundException
     */
    public function testSwitchPinMessage(): void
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

        $this->assertFalse($this->chatMessagesRepository->isPinned($message->id, $this->user->f_id));

        $this->chatMessagesRepository->switchPin($message->id, $this->user->f_id);

        $message->refresh();

        $this->asserttrue($this->chatMessagesRepository->isPinned($message->id, $this->user->f_id));
    }

    public function testGetUnseenMessagesSuccess(): void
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

        $messages = $this->chatMessagesRepository->getUnseenByRoomId($room['id'], $this->user->f_id);

        $this->assertTrue(count($messages) > 0);
    }
}
