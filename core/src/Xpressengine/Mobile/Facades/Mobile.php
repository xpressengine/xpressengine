<?php

/**
 * Class Mobile
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Mobile\Facades;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Device\Enums\DeviceMode;
use Xpressengine\Mobile\MobileDetector;

/**
 * Class Mobile
 *
 * 플러그인과 legacy 코드가 쓰는 Mobile detector 정적 접근 경계다.
 *
 * [Compatibility]
 * provider는 기존 `xe.mobile` alias도 유지하지만 facade는 concrete detector binding을 우선 사용한다.
 *
 * @method static bool detect(Request $request, bool $forceUserAgent = false)
 * @method static DeviceMode detectDeviceMode(Request $request, bool $forceUserAgent = false)
 *
 * @see MobileDetector
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Mobile extends Facade
{
    /**
     * legacy static API가 core mobile detector binding을 바라보게 한다.
     */
    protected static function getFacadeAccessor(): string
    {
        return MobileDetector::class;
    }
}
