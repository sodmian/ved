<?php

declare(strict_types=1);

namespace Tests\Feature\Order;

use App\Chat\Application\Models\ChatMessages;
use App\Chat\Application\Models\ChatPinnedMessages;
use App\Chat\Application\Models\ChatRooms;
use App\Chat\Application\Models\ChatSubscribers;
use App\Chat\Application\Repositories\ChatRoomsRepository;
use App\Common\Domain\Exceptions\UnauthorizedUserException;
use App\Order\Application\UseCases\Queries\GetOrderQuery;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class OrderControllerTest extends TestCase
{
    /**
     * @throws UnauthorizedUserException
     */
    public function testIndexSuccess(): void
    {
        $items = (new GetOrderQuery())->handle();
        $item = array_pop($items);

        $room = ChatRooms::factory()
            ->create([
                'name' => $item->spec_name,
                'entity_name' => ChatRoomsRepository::ENTITY_DT,
                'entity_id' => $item->spec_id,
            ]);

        ChatSubscribers::create([
            'room_id' => $room->id,
            'user_id' => $this->user->f_id,
            'visited_at' => $this->faker->dateTime,
        ]);

        $message = ChatMessages::factory()
            ->withUserId($this->user->f_id)
            ->withRoomId($room->id)
            ->create();

        ChatPinnedMessages::create([
            'message_id' => $message->id,
            'user_id' => $this->user->f_id,
        ]);

        $user = $this->getUserById(170);
        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerTokenForUser($user->f_login, $user->f_password)])
            ->getJson(
                route('order.index')
            );

        $response->assertStatus(200)
            ->assertJsonStructure([
                '*' => [
                    "spec_id",
                    "dog_id",
                    "manager_name",
                    "spec_name",
                    "spec_status" => [
                        "key",
                        "value",
                    ],
                    "spec_comment",
                    "client_name",
                    "product_name",
                    "has_freight",
                    "max_route_date",
                    "custom_declaration" => [
                        "id",
                        "status",
                        "send_date",
                        "realise_date",
                        "date_comment",
                    ],
                    "sea_route" => [
                        "num",
                        "consignment",
                        "begin_date",
                        "end_date",
                    ],
                    "invoices",
                    "container_releases",
                    "containers",
                    "product_invoices",
                    "f_dttoclnt",
                    "sub_spec_name",
                    "custom_arrive_min_date",
                    "days_to_custom_arrive",
                    "chat" => [
                        "messages",
                        "roomId",
                        "roomName",
                        "entityName",
                        "entityId",
                        "unseenMessageCount",
                    ]
                ]
            ]);
    }
}
