<?php

namespace App\CarPickup\Domain\Policies;

class CarPickupPolicy
{
    public static function show(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }
}
