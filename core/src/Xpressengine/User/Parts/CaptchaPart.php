<?php

/**
 * Class CaptchaPart
 *
 * @category    User
 * @package     Xpressengine\User\Parts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Parts;

use App\Facades\XeCaptcha;
use Illuminate\Support\HtmlString;
use Xpressengine\Captcha\Rules\CaptchaVerificationRule;
use Xpressengine\Captcha\UIObjects\Captcha;

/**
 * Class CaptchaPart
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CaptchaPart extends RegisterFormPart
{
    public const string ID = 'captcha';

    public const string NAME = 'CAPTCHA';

    public const string DESCRIPTION = 'xe::descCaptcha';

    public function render()
    {
        return new HtmlString(Captcha::make([])->render());
    }

    public static function isAvailable(): bool
    {
        return XeCaptcha::available();
    }

    public function validate()
    {
        if (! self::isAvailable()) {
            return [];
        }

        $this->traitValidate($this->request, [
            '__logic' => [CaptchaVerificationRule::make()],
        ]);

        return [];
    }
}
