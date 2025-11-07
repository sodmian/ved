<?php

declare(strict_types=1);

namespace App\User\Infrastructure\EloquentModels;

use Illuminate\Database\Eloquent\Model;

class PresetStorageUsageHistoryModel extends Model
{
    protected $table = 'user_preset_storage_usage_history';

    public $timestamps = false;

    protected $primaryKey = 'user_preset_storage_id';

    protected $fillable = ['user_preset_storage_id', 'user_id', 'used_at'];
}
