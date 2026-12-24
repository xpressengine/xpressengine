<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Closure;

trait ValidatesIdentifiers
{
    private function identifier(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) && ! is_int($value)) {
                $fail('validation.string')->translate();
            }
        };
    }
}
