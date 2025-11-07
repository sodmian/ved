<?php

declare(strict_types=1);

namespace App\Chat\Application\Models;

use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @method ChatMentionedUsersInMessages create(array $attributes)
 */
class ChatMentionedUsersInMessages extends Model
{
    use HasFactory;

    protected $table = 'chat_mentioned_users_in_messages';

    protected $fillable = [
        'message_id',
        'user_id',
    ];

    public $timestamps = false;

    public function user(): HasOne
    {
        return $this->hasOne(UserLegacyEloquentModel::class, 'f_id', 'user_id');
    }
}
