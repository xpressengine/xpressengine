<?php

/**
 * Class ResolveMobileModeAction
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Mobile\Actions;

use Illuminate\Http\Request;
use Xpressengine\Device\Enums\DeviceMode;
use Xpressengine\Mobile\MobileDetector;

/**
 * Class ResolveMobileModeAction
 *
 * 요청의 모바일 모드 판별을 애플리케이션 유스케이스로 노출한다.
 *
 * - Controller/service 계층이 `MobileDetector` 구현 세부사항에 직접 의존하지 않도록 분리한다.
 * - 판별 정책 변경은 detector에 위임하고, 이 action은 호출 경계만 유지한다.
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ResolveMobileModeAction
{
    /**
     * 판별 정책 구현체를 action 경계 뒤에 고정한다.
     */
    public function __construct(
        private MobileDetector $mobileDetector,
    ) {
    }

    /**
     * 요청 기반 모바일 판별을 detector 경계로 위임한다.
     */
    public function __invoke(Request $request): bool
    {
        return $this->mobileDetector->detect($request);
    }

    /**
     * 요청 기반 판별 결과를 Device mode enum으로 반환한다.
     */
    public function resolveDeviceMode(Request $request): DeviceMode
    {
        return $this->mobileDetector->detectDeviceMode($request);
    }
}
