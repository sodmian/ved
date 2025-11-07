<?php

declare(strict_types=1);

namespace App\User\Application\Resources;

use App\User\Infrastructure\EloquentModels\UserLegacyEloquentModel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

final class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if (is_array($this->resource)) {
            $user = $this->resource;
        } else {
            $user = UserLegacyEloquentModel::find($this->resource)->toArray();
        }

        $userFullName = trim(
            $user['f_name1'].' '.$user['f_name2'].' '.$user['f_name3']
        );

        $userShortName = trim(
            $user['f_name1'].' '
            .Str::upper(Str::substr($user['f_name2'], 0, 1).'. ')
            .trim(
                ($user['f_name3'])
                    ? ' '.Str::upper(Str::substr($user['f_name3'], 0, 1).'.')
                    : ''
            )
        );

        return [
            'id' => $user['f_id'],
            'fullName' => $userFullName,
            'shortName' => $userShortName,
        ];
    }
}
