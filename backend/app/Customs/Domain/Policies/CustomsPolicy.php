<?php

namespace App\Customs\Domain\Policies;

class CustomsPolicy
{
    public static function show(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }
}
