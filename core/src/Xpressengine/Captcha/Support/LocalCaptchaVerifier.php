<?php

/**
 * Class LocalCaptchaVerifier
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

declare(strict_types=1);

namespace Xpressengine\Captcha\Support;

use Illuminate\Http\Request;
use Xpressengine\Captcha\Contracts\LocalCaptchaVerifier as Verifier;

final readonly class LocalCaptchaVerifier implements Verifier
{
    // Only image presets are safe to pass to the package's configuration loader.
    public const array PRESETS = ['default', 'flat', 'mini', 'inverse', 'math'];

    public function available(): bool
    {
        return function_exists('captcha_src') && function_exists('captcha_check');
    }

    public function verify(Request $request, string $inputName, string $configName): bool
    {
        $answer = $request->input($inputName);

        if (! is_string($answer) || blank($answer) || ! $this->available()) {
            return false;
        }

        $key = $request->input('key');

        if ($key === null || $key === '') {
            return captcha_check($answer);
        }

        return is_string($key) && in_array($configName, self::PRESETS, true)
            && function_exists('captcha_api_check') && captcha_api_check($answer, $key, $configName);
    }
}
