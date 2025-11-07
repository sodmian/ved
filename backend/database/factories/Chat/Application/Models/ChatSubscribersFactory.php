<?php

declare(strict_types=1);

namespace Database\Factories\Chat\Application\Models;

use App\Chat\Application\Models\ChatRooms;
use App\Chat\Application\Models\ChatSubscribers;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

final class ChatSubscribersFactory extends Factory
{
    protected $model = ChatSubscribers::class;

    public function definition()
    {
        return [
            'visited_at' => $this->faker->dateTime,
        ];
    }

    public function withRoomId(int $roomId): self
    {
        return $this->state([
            'room_id' => $roomId,
        ]);
    }

    public function withUserId(int $userId): self
    {
        return $this->state([
            'user_id' => $userId,
        ]);
    }
}
