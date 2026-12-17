<?php

namespace Xpressengine\Captcha\Contracts;

use Illuminate\Http\Request;

interface LocalCaptchaVerifier
{
    public function available(): bool;

    public function verify(Request $request, string $inputName, string $configName): bool;
}
