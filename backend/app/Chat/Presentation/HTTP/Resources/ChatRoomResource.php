<?php

namespace App\Chat\Presentation\HTTP\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatRoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'name' => $this->resource['name'],
            'lastMessageAt' => Carbon::parse($this->resource['last_message_at']),
            'unseenMessageCount' => $this->resource['unseen_messages'],
        ];
    }
}
