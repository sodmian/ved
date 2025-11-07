<?php

declare(strict_types=1);

namespace App\CarPickup\Application\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int|null $spec_id
 * @property string|null $route_arrive_date
 * @property int|null $route_status_id.
 */
class ViewCarpickup extends Model
{
    protected $primaryKey = 'route_id';

    protected $table = 'view_carpickup';

    public $timestamps = false;
}
