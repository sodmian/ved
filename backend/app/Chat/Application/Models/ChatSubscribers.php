<?php

declare(strict_types=1);

namespace App\Chat\Application\Models;

use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @method ChatSubscribers create(array $attributes)
 */
class ChatSubscribers extends Model
{
    use HasFactory;

    protected $table = 'chat_subscribers';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = [
        'room_id',
        'user_id',
        'visited_at',
    ];

    protected $casts = [
        'visited_at' => 'datetime:Y-m-d H:i:s.v',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(UserLegacyEloquentModel::class, 'f_id', 'user_id');
    }

    public function room(): HasOne
    {
        return $this->hasOne(ChatRooms::class, 'id', 'room_id');
    }
}
