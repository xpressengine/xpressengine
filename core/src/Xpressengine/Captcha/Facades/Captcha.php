<?php

/**
 * Class Captcha
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Contracts\CaptchaDriver;
use Xpressengine\Captcha\Drivers\GoogleRecaptcha;
use Xpressengine\Captcha\Drivers\LocalCaptcha;
use Xpressengine\Captcha\Drivers\NaverCaptcha;

/**
 * CAPTCHA manager를 정적 API로 노출한다.
 *
 * 이 facade는 `xe.captcha` 계열 호출자가 드라이버 선택, 렌더링, 검증, 오류 조회를
 * 같은 공개 경계에서 사용할 수 있게 유지한다.
 *
 * @method static bool verify(?string $driverName = null)
 * @method static string render(?string $driverName = null)
 * @method static bool available(?string $driverName = null)
 * @method static array<int|string, string> errors(?string $driverName = null)
 * @method static CaptchaDriver driver(?string $driverName = null)
 * @method static GoogleRecaptcha createGoogleDriver()
 * @method static LocalCaptcha createLocalDriver()
 * @method static NaverCaptcha createNaverDriver()
 * @method static string getDefaultDriver()
 * @method static void setDefaultDriver(string $driverName)
 * @method static bool supportsDriver(string $driverName)
 * @method static array<int, string> supportedDriverNames()
 *
 * @see CaptchaManager
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class Captcha extends Facade
{
    /**
     * 퍼사드를 CaptchaManager 클래스 바인딩에 직접 연결한다.
     */
    protected static function getFacadeAccessor(): string
    {
        return CaptchaManager::class;
    }
}
