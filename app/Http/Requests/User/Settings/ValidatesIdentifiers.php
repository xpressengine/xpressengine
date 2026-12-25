<?php

/**
 * Trait ValidatesIdentifiers
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Closure;

/**
 * Trait ValidatesIdentifiers
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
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
