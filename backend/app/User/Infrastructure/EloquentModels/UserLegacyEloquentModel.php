<?php

namespace App\User\Infrastructure\EloquentModels;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Tymon\JWTAuth\Contracts\JWTSubject;

/**
 * @property int    $f_id
 * @property string $f_name1
 * @property string $f_name2
 * @property string $f_name3
 * @property string $f_login
 * @property string $f_password
 * @property bool   $f_isadmin
 * @property bool   $f_isactived
 * @property int    $f_persmenu
 */
class UserLegacyEloquentModel extends Authenticatable implements JWTSubject
{
    use HasFactory;
    use HasApiTokens;
    use Notifiable;

    protected $table = 'veda_users';

    protected $primaryKey = 'f_id';

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'f_password',
    ];

    public $timestamps = false;

    public function getAuthPassword(): string
    {
        return bcrypt($this->f_password);
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }
}
