<?php

/**
 * Class TranslationKeyCast
 *
 * @category    Database
 * @package     Xpressengine\Database\Eloquent\Casts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Database\Eloquent\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Class TranslationKeyCast
 *
 * @category    Database
 * @package     Xpressengine\Database\Eloquent\Casts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @implements CastsAttributes<string|null, never>
 */
final readonly class TranslationKeyCast implements CastsAttributes
{
    public function __construct(private string $field)
    {
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        $source = $attributes[$this->field] ?? null;

        return self::isKey($source) ? $source : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): never
    {
        throw new LogicException("Translation key [{$key}] is read-only.");
    }

    public static function isKey(mixed $value): bool
    {
        return is_string($value) && str_starts_with($value, 'user::');
    }
}
