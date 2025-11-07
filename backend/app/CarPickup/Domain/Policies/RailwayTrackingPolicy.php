<?php

namespace App\CarPickup\Domain\Policies;

class RailwayTrackingPolicy
{
    public static function show(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }
}
