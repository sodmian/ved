<?php

namespace App\Chat\Presentation\HTTP\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $result = [
            'id' => $this->resource['id'],
            'user' => ChatUserResource::make($this->resource['user']),
            'message' => $this->resource['message'],
            'isPinned' => (bool) $this->resource['pinned'],
            'createdAt' => $this->resource['created_at'],
            'updatedAt' => $this->resource['updated_at'],
        ];

        if (isset($this->resource['room'])) {
            $result['room'] = [
                'id' => $this->resource['room']['id'],
                'visitedAt' => $this->resource['room']['visited_at'],
            ];
        }

        return $result;
    }
}
