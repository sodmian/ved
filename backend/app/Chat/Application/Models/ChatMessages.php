<?php

declare(strict_types=1);

namespace App\Chat\Application\Models;

use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @method ChatMessages create(array $attributes)
 *
 * @property bool $pinned;
 */
class ChatMessages extends Model
{
    use HasFactory;

    protected $table = 'chat_messages';

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = [
        'room_id',
        'user_id',
        'message',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(UserLegacyEloquentModel::class, 'f_id', 'user_id');
    }
}
