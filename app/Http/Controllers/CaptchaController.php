<?php

/**
 * Class CaptchaController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Drivers\NaverCaptcha;

/**
 * Class CaptchaController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CaptchaController extends Controller
{
    public function naverReissue(CaptchaManager $captchaManager)
    {
        if ($captchaManager->getDefaultDriver() !== 'naver') {
            abort(403);
        }

        /** @var NaverCaptcha $driver */
        $driver = $captchaManager->driver('naver');
        $key = $driver->issueKey();

        return XePresenter::makeApi([
            'key' => $key,
            'img' => $driver->getImageUrl($key),
        ]);
    }
}
