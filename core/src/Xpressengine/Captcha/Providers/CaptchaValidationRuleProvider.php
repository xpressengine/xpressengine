<?php

namespace Xpressengine\Captcha\Providers;

use Illuminate\Support\ServiceProvider;
use Xpressengine\Captcha\Rules\CaptchaVerificationRule;

class CaptchaValidationRuleProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->afterResolving('validator', function ($validator) {
            $validator->extendImplicit('xe_captcha', function ($attribute, $value, $parameters) {
                $valid = true;
                CaptchaVerificationRule::make($parameters[0] ?? null)->validate($attribute, $value, function () use (&$valid) {
                    $valid = false;
                });
                return $valid;
            }, xe_trans('xe::msgFailToPassCAPTCHA'));
        });
    }
}
