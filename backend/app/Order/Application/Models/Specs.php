<?php

declare(strict_types=1);

namespace App\Order\Application\Models;

use Illuminate\Database\Eloquent\Model;

class Specs extends Model
{
    protected $primaryKey = 'f_id';

    protected $table = 'veda_specs';

    public $timestamps = false;
}
