<?php

namespace App\Support;

class FormInput
{
    public static function old(string $key, string|int|null $default = null): string|int|null
    {
        $value = old($key, $default);

        return is_string($value) || is_int($value) || $value === null ? $value : $default;
    }
}
