<?php

/**
 * Class CaptchaMacroProvider
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Captcha\Facades\Captcha;

/**
 * Class CaptchaMacroProvider
 *
 * 요청 객체에 CAPTCHA 검증 편의 메서드를 추가한다.
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CaptchaMacroProvider extends ServiceProvider
{
    /**
     * 모든 요청 객체가 `verifyCaptcha()`를 호출할 수 있도록 매크로를 등록한다.
     */
    public function boot(Request $request): void
    {
        $request->macro(
            'verifyCaptcha',
            fn (?string $driverName = null): bool => Captcha::verify($driverName),
        );
    }
}
