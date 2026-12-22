<?php

namespace Xpressengine\Captcha\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Xpressengine\Captcha\CaptchaManager;

final class CaptchaVerificationRule implements ValidationRule
{
    public bool $implicit = true;

    public function __construct(private readonly CaptchaManager $captcha, private readonly ?string $driverName = null)
    {
    }

    public static function make(?string $driverName = null): self
    {
        return new self(app('xe.captcha'), $driverName);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $verified = $this->captcha->verify($this->driverName);
        } catch (\Xpressengine\Captcha\CaptchaException|\InvalidArgumentException|\RuntimeException $error) {
            if (config('app.debug', false)) {
                throw $error;
            }
            $verified = false;
        }

        if (! $verified) {
            $fail(xe_trans('xe::msgFailToPassCAPTCHA'));
        }
    }
}
