<?php

namespace Xpressengine\Captcha\Services;

use Illuminate\Contracts\View\Factory;
use Illuminate\Http\Request;
use Xpressengine\Captcha\CaptchaInterface;
use Xpressengine\Captcha\Contracts\LocalCaptchaVerifier;

class LocalCaptcha implements CaptchaInterface
{
    public function __construct(
        private readonly Request $request,
        private readonly Factory $view,
        private readonly string $configName,
        private readonly string $inputName,
        private readonly LocalCaptchaVerifier $verifier,
    ) {
    }

    public function available()
    {
        return $this->verifier->available();
    }

    public function verify()
    {
        return $this->verifier->verify($this->request, $this->inputName, $this->configName);
    }

    public function render()
    {
        return $this->available()
            ? $this->view->make('captcha.local', ['name' => $this->inputName, 'config' => $this->configName])->render()
            : '';
    }

    public function errors()
    {
        return [];
    }

    public function getInputName()
    {
        return $this->inputName;
    }

    public function getConfigName(): string
    {
        return $this->configName;
    }
}
