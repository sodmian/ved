<?php

namespace App\Route\Domain\Policies;

class RoutePolicy
{
    public static function show(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }
}
