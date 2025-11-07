<?php

declare(strict_types=1);

namespace App\Chat\Application\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @method ChatRooms create(array $attributes)
 * @method ChatRooms find(int $id)
 */
class ChatRooms extends Model
{
    use HasFactory;

    protected $table = 'chat_rooms';

    protected $fillable = [
        'entity_name',
        'entity_id',
    ];

    public $timestamps = false;

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessages::class, 'room_id', 'id');
    }

    public function subscribers(): HasMany
    {
        return $this->hasMany(ChatSubscribers::class, 'room_id', 'id');
    }
}
