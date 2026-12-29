<?php

/**
 * Class GoogleRecaptcha
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Drivers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Drivers;

use Illuminate\Http\Request;
use ReCaptcha\ReCaptcha;
use ReCaptcha\Response;
use SensitiveParameter;
use Throwable;
use Xpressengine\Captcha\Contracts\CaptchaDriver;
use Xpressengine\Presenter\Html\FrontendHandler;

/**
 * Class GoogleRecaptcha
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Drivers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class GoogleRecaptcha implements CaptchaDriver
{
    private ?Response $response = null;

    private string $inputFieldName = 'g-recaptcha-response';

    public function __construct(
        private readonly string $siteKey,
        #[SensitiveParameter]
        private readonly string $secret,
        private readonly Request $request,
        private readonly FrontendHandler $frontendHandler,
        private ?ReCaptcha $reCaptcha = null,
    ) {
    }

    public function verify(): bool
    {
        $this->response = null;
        $value = $this->resolveStringInput($this->getInputName());

        if ($value === '' || ! $this->available()) {
            return false;
        }

        try {
            $this->response = $this->createReCaptchaInstance()
                ->setExpectedHostname($this->request->getHost())
                ->verify($value, $this->request->ip());
        } catch (Throwable) {
            return false;
        }

        return $this->response->isSuccess();
    }

    public function errors(): array
    {
        return $this->response?->getErrorCodes() ?? [];
    }

    public function render(): string
    {
        $this->frontendHandler->js('https://www.google.com/recaptcha/api.js')->appendTo('head')->load();

        return '<div class="g-recaptcha" data-sitekey="'.e($this->siteKey).'"></div>';
    }

    public function getInputName(): string
    {
        return $this->inputFieldName;
    }

    public function available(): bool
    {
        if (blank($this->siteKey) || blank($this->secret)) {
            return false;
        }

        try {
            $this->createReCaptchaInstance();
        } catch (Throwable) {
            return false;
        }

        return true;
    }

    public function getName(): string
    {
        return 'Google reCAPTCHA';
    }

    public function getDescription(): string
    {
        return 'Google에서 제공하는 자동화 방지용 CAPTCHA 서비스입니다.';
    }

    private function createReCaptchaInstance(): ReCaptcha
    {
        if (! $this->reCaptcha instanceof ReCaptcha) {
            $this->reCaptcha = new ReCaptcha($this->secret);
        }

        return $this->reCaptcha;
    }

    private function resolveStringInput(string $key): string
    {
        $value = $this->request->input($key, '');

        return is_scalar($value) ? (string) $value : '';
    }
}
