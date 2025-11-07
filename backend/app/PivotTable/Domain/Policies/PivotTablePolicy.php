<?php

namespace App\PivotTable\Domain\Policies;

class PivotTablePolicy
{
    public static function show(): bool
    {
        return auth()->user()?->f_isactived ?? false;
    }
}
