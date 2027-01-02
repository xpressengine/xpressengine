<?php

/**
 * Class CaptchaVerificationRule
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Rules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use InvalidArgumentException;
use RuntimeException;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Exceptions\CaptchaException;

/**
 * Class CaptchaVerificationRule
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Rules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class CaptchaVerificationRule implements ValidationRule
{
    public bool $implicit;

    private function __construct(
        private CaptchaManager $captchaManager,
        private ?string $driverName,
    ) {
        // The token is read from the request, not the field being validated.
        $this->implicit = true;
    }

    public static function make(?string $driverName = null): self
    {
        return new self(app(CaptchaManager::class), $driverName !== '' ? $driverName : null);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->passes()) {
            $fail(xe_trans('xe::msgFailToPassCAPTCHA'));
        }
    }

    public function passes(): bool
    {
        try {
            return $this->captchaManager->available($this->driverName)
                && $this->captchaManager->verify($this->driverName);
        } catch (CaptchaException|InvalidArgumentException|RuntimeException) {
            // An unavailable verification service must not authorize the request.
            return false;
        }
    }
}
