<?php

namespace Xpressengine\Captcha\Support;

use Illuminate\Http\Request;
use Xpressengine\Captcha\Contracts\LocalCaptchaVerifier as VerifierContract;

final class LocalCaptchaVerifier implements VerifierContract
{
    public function available(): bool
    {
        return function_exists('captcha_check') && function_exists('captcha_src');
    }

    public function verify(Request $request, string $inputName, string $configName): bool
    {
        $input = $request->input($inputName);
        if (! $this->available() || ! is_string($input) || $input === '') {
            return false;
        }

        $key = $request->input('key');
        if (is_string($key) && $key !== '' && function_exists('captcha_api_check')) {
            return captcha_api_check($input, $key, $configName);
        }

        return captcha_check($input);
    }
}
