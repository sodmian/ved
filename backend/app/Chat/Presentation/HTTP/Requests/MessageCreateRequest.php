<?php

declare(strict_types=1);

namespace App\Chat\Presentation\HTTP\Requests;

use App\Chat\Application\DTO\ChatMessageDTO;
use Illuminate\Foundation\Http\FormRequest;

final class MessageCreateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'roomId' => 'sometimes|required_without:entityId|integer|exists:chat_rooms,id',
            'entityName' => 'sometimes|required_without:roomId|string',
            'entityId' => 'sometimes|required_without:roomId|integer',
            'message' => 'required|string',
        ];
    }

    public function getDto(): ChatMessageDTO
    {
        return new ChatMessageDTO(
            $this->input('message'),
            (int) $this->input('roomId'),
            $this->input('entityName'),
            (int) $this->input('entityId'),
        );
    }
}
