<?php

/**
 * Class ThemeInvalidException
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Exceptions;

use Xpressengine\Theme\Constructs\AbstractTheme;

/**
 * Class ThemeInvalidException
 *
 * Theme 도메인의 invalid 상태를 의미별 factory method로 생성한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeInvalidException extends ThemeException
{
    protected $message = 'Invalid theme value.';

    /**
     * Theme component class-string이 AbstractTheme 계약을 만족하지 않을 때 사용한다.
     */
    public static function componentClass(mixed $actual, string $expected = AbstractTheme::class): self
    {
        return self::withMessage(
            'Invalid theme component class. Expected ":expected", got ":actual".',
            [
                'expected' => $expected,
                'actual' => is_string($actual) ? $actual : get_debug_type($actual),
            ],
        );
    }
}
