<?php

namespace App\Insurance\Domain\Policies;

class InsurancePolicy
{
    public static function show(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }
}
