<?php

declare(strict_types=1);

namespace Xpressengine\Database\Eloquent\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/** @implements CastsAttributes<string|null, string|null> */
final class TranslationCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::resolve($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return $value;
    }

    public static function resolve(?string $value, ?string $locale = null): ?string
    {
        return TranslationKeyCast::isKey($value) ? xe_trans($value, [], $locale) : $value;
    }
}
