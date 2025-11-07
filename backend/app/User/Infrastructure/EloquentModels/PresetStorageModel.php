<?php

declare(strict_types=1);

namespace App\User\Infrastructure\EloquentModels;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int    $user_id
 * @property string $description
 * @property string $key
 * @property array  $value
 * @property Carbon $used_at
 */
class PresetStorageModel extends Model
{
    protected $table = 'user_preset_storage';

    protected $fillable = ['user_id', 'description', 'key', 'value'];

    protected $casts = [
        'value' => 'json',
    ];
}
