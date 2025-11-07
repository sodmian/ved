<?php

declare(strict_types=1);

namespace App\Chat\Application\Models;

use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @method ChatPinnedMessages create(array $attributes)
 */
class ChatPinnedMessages extends Model
{
    use HasFactory;

    protected $table = 'chat_pinned_messages';

    public $timestamps = false;

    protected $fillable = [
        'message_id',
        'user_id',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(UserLegacyEloquentModel::class, 'f_id', 'user_id');
    }

    public function message(): HasOne
    {
        return $this->hasOne(ChatMessages::class, 'id', 'message_id');
    }
}
