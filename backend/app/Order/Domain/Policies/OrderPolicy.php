<?php

namespace App\Order\Domain\Policies;

class OrderPolicy
{
    public static function show(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }
}
