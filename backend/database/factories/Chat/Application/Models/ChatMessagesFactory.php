<?php

declare(strict_types=1);

namespace Database\Factories\Chat\Application\Models;

use App\Chat\Application\Exceptions\EntityNotFoundException;
use App\Chat\Application\Models\ChatMessages;
use App\Chat\Application\Models\ChatRooms;
use App\Chat\Application\Models\ChatSubscribers;
use App\Chat\Application\Repositories\ChatMessagesRepository;
use App\Chat\Application\Repositories\ChatRoomsRepository;
use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

final class ChatMessagesFactory extends Factory
{
    protected $model = ChatMessages::class;

    public function definition(): array
    {
        return [
            'message' => $this->faker->text,
        ];
    }

    public function withUserId(int $userId): self
    {
        return $this->state([
            'user_id' => $userId,
        ]);
    }

    public function withRoomId(int $roomId): self
    {
        return $this->state([
            'room_id' => $roomId,
        ]);
    }
}
