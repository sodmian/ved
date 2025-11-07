<?php

declare(strict_types=1);

namespace Tests\Feature\Customs;

use App\Chat\Application\Models\ChatMessages;
use App\Chat\Application\Models\ChatPinnedMessages;
use App\Chat\Application\Models\ChatRooms;
use App\Chat\Application\Models\ChatSubscribers;
use App\Chat\Application\Repositories\ChatRoomsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CustomsControllerTest extends TestCase
{
    public function testIndexSuccess(): void
    {
        $item = DB::table('view_customs_detail')
            ->whereNotNull('DT_spec_name')
            ->select(['DT_spec_name as entity_name', 'DT_spec_id as entity_id'])
            ->first();

        $room = ChatRooms::factory()
            ->create([
                'name' => ChatRoomsRepository::ENTITY_DT,
                'entity_name' => Str::camel(ChatRoomsRepository::ENTITY_DT),
                'entity_id' => $item->entity_id,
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

        $response = $this
            ->withHeaders(['Authorization' => $this->getBearerToken()])
            ->getJson(
                route('customs.index')
            );

        $response->assertStatus(200)
            ->assertJsonStructure([
                '*' => [
                    "custom_id",
                    "DT_client",
                    "ktk_nums",
                    "DT_spec_id",
                    "DT_spec_name",
                    "DT_spec_main_id",
                    "DT_spec_main_name",
                    "spec_fileserver_path",
                    "custom_DO_date",
                    "custom_goods_name",
                    "route_date_arrive_in_custom",
                    "spec_manager",
                    "custom_manager_declarant",
                    "custom_manager_declarant_id",
                    "custom_manager_declarant_type",
                    "custom_manager_TO",
                    "spec_main_comment_date",
                    "spec_comment_TO",
                    "spec_TO_check_vvoz",
                    "spec_TO_check_tnved",
                    "spec_TO_check_mark",
                    "custom_comments",
                    "custom_to_declarant_date",
                    "custom_getting_DT_date",
                    "custom_status",
                    "custom_DT_date",
                    "R2_text",
                    "custom_num",
                    "DT_days_transfering_of_comment",
                    "R15_text",
                    "f_SEA_check",
                    "f_insurance_check",
                    "f_customs_payments_check",
                    "f_T",
                    "f_N",
                    "f_D",
                    "f_complexity",
                    "f_complexity_calculated",
                    "f_complexity_comment",
                    "days_from_DO_date",
                    "days_before_arrival_date",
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
