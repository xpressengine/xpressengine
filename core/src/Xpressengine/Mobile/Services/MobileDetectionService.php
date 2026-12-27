<?php

/**
 * Class MobileDetectionService
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Mobile\Services;

use Illuminate\Http\Request;
use Xpressengine\Device\Enums\DeviceMode;
use Xpressengine\Mobile\Actions\ResolveMobileModeAction;

/**
 * Class MobileDetectionService
 *
 * 외부 계층에 모바일 판별 결과만 제공하는 서비스 진입점이다.
 *
 * - detector 선택과 판별 우선순위는 action 내부에 숨긴다.
 * - 호출자는 `Request`를 전달하고 boolean 또는 Device mode 결과만 소비한다.
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class MobileDetectionService
{
    /**
     * 외부 서비스 호출을 단일 action 경계로 위임한다.
     */
    public function __construct(
        private ResolveMobileModeAction $resolveMobileModeAction,
    ) {
    }

    /**
     * 외부 호출자가 판별 정책을 알지 못해도 mobile 여부를 조회할 수 있게 한다.
     */
    public function isMobile(Request $request): bool
    {
        return ($this->resolveMobileModeAction)($request);
    }

    /**
     * 외부 호출자가 mobile/desktop 문자열을 직접 조립하지 않도록 Device mode enum을 제공한다.
     */
    public function deviceMode(Request $request): DeviceMode
    {
        return $this->resolveMobileModeAction->resolveDeviceMode($request);
    }
}
