<?php

namespace App\Container\Domain\Policies;

class ContainerPolicy
{
    public static function show(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }
}
