<?php

/**
 * Class MobileBladeCondition
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Directives
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Mobile\Directives;

use Xpressengine\Http\Request;

/**
 * Class MobileBladeCondition
 *
 * Mobile 전용 Blade 조건부 directive의 판별 콜백을 제공한다.
 *
 * - directive 이름은 테마와 플러그인이 직접 사용하는 공개 계약으로 유지한다.
 * - 조건 판별은 `Request::isMobile()`에만 의존해 Theme/Skin/Presenter와 같은 규칙을 공유한다.
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Directives
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MobileBladeCondition
{
    /**
     * Blade에서는 `@mobileonly ... @endmobileonly` 블록으로 mobile 전용 영역을 렌더링한다.
     */
    public const string MOBILE_ONLY = 'mobileonly';

    /**
     * Blade에서는 `@desktoponly ... @enddesktoponly` 블록으로 desktop 전용 영역을 렌더링한다.
     */
    public const string DESKTOP_ONLY = 'desktoponly';

    /**
     * 상태를 갖지 않는 static directive 콜백만 제공하므로 인스턴스 생성을 막는다.
     */
    private function __construct()
    {
    }

    /**
     * `@mobileonly` 조건을 현재 요청의 Mobile resolver에 연결한다.
     */
    public static function mobileOnly(): bool
    {
        return self::request()->isMobile();
    }

    /**
     * `@desktoponly` 조건은 mobile 판별의 반대값으로만 계산한다.
     */
    public static function desktopOnly(): bool
    {
        return ! self::mobileOnly();
    }

    /**
     * XE 확장 Request를 사용해 `isMobile()` 매크로 경계를 보존한다.
     */
    private static function request(): Request
    {
        return app(
            abstract: 'request',
        );
    }
}
