<?php

namespace App\Common\Application\Rules;

use Illuminate\Contracts\Validation\ValidationRule;

class ArrayNotIntersect implements ValidationRule
{
    protected array $otherArrays;

    public function __construct(array ...$otherArrays)
    {
        $this->otherArrays = $otherArrays;
    }

    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        if (!is_array($value)) {
            $fail('The :attribute is not array');
        }

        foreach ($this->otherArrays as $otherArray) {
            if (array_intersect($value, $otherArray)) {
                $fail('The :attribute array should not intersect with the other arrays');
            }
        }
    }
}
