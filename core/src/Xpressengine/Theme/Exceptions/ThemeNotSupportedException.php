<?php

/**
 * Class ThemeNotSupportedException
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

/**
 * Class ThemeNotSupportedException
 *
 * Theme 도메인의 unsupported 상태를 의미별 factory method로 생성한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeNotSupportedException extends ThemeException
{
    protected $message = 'This theme feature is not supported.';

    /**
     * 설정 화면을 제공하지 않는 Theme에 설정 작업을 요청할 때 사용한다.
     */
    public static function setting(): self
    {
        return self::withMessage(
            'This theme is not support a setting page.',
        );
    }
}
