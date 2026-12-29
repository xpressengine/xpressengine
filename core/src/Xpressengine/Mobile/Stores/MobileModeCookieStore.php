<?php

/**
 * Class MobileModeCookieStore
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Mobile\Stores;

use Illuminate\Contracts\Cookie\QueueingFactory as CookieJar;
use Illuminate\Http\Request;

/**
 * Class MobileModeCookieStore
 *
 * `mobile` 사용자 선택 쿠키의 조회와 갱신을 담당한다.
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MobileModeCookieStore
{
    /**
     * 기존 링크와 플러그인이 공유하는 사용자 선택 쿠키 이름이다.
     */
    private const string MODE_COOKIE_NAME = 'mobile';

    /**
     * 사용자가 선택한 mobile/desktop 모드를 2시간 동안 유지한다.
     */
    private const int MODE_COOKIE_TTL_MINUTES = 120;

    public function __construct(
        private readonly CookieJar $cookieJar,
    ) {
    }

    /**
     * 이전 요청에서 저장된 UX 선택값만 복원한다.
     */
    public function resolve(Request $request): ?bool
    {
        return $this->parseModeValue(
            $request->cookies->get(key: self::MODE_COOKIE_NAME),
        );
    }

    /**
     * 쿼리 파라미터로 들어온 사용자 선택을 다음 요청에서도 유지한다.
     */
    public function queue(bool $isMobile): void
    {
        $cookieName = self::MODE_COOKIE_NAME;
        $cookieValue = $isMobile ? '1' : '0';
        $minutes = self::MODE_COOKIE_TTL_MINUTES;

        $this->cookieJar->queue(
            $cookieName,
            $cookieValue,
            $minutes,
        );
    }

    /**
     * public contract로 허용한 cookie mode 값만 boolean 판별 결과로 변환한다.
     */
    private function parseModeValue(mixed $value): ?bool
    {
        if (! is_scalar($value)) {
            return null;
        }

        return match ((string) $value) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }
}
