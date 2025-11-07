<?php

declare(strict_types=1);

namespace Database\Factories\Chat\Application\Models;

use App\Chat\Application\Exceptions\EntityNotFoundException;
use App\Chat\Application\Models\ChatRooms;
use App\Chat\Application\Repositories\ChatRoomsRepository;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

final class ChatRoomsFactory extends Factory
{
    protected $model = ChatRooms::class;

    public function definition(): array
    {
        $spec = DB::table('veda_specs')
            ->select('f_id as id')
            ->inRandomOrder()
            ->first();

        /** @var ChatRoomsRepository $roomRepository */
        $roomRepository = app(ChatRoomsRepository::class);

        return [
            'name' => $roomRepository->generateRoomNameForVedaDt('veda_dt', $spec->id),
            'entity_name' => ChatRoomsRepository::ENTITY_DT,
            'entity_id' => $spec->id,
        ];
    }
}
