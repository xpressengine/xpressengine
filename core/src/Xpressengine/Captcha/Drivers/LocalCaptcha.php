<?php

/**
 * Class LocalCaptcha
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Drivers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

declare(strict_types=1);

namespace Xpressengine\Captcha\Drivers;

use Illuminate\Http\Request;
use Illuminate\View\Factory as ViewFactory;
use Xpressengine\Captcha\Contracts\CaptchaDriver;
use Xpressengine\Captcha\Contracts\LocalCaptchaVerifier;
use Xpressengine\Captcha\Support\LocalCaptchaVerifier as ImageVerifier;

final readonly class LocalCaptcha implements CaptchaDriver
{
    private LocalCaptchaVerifier $verifier;

    public function __construct(
        private Request $request,
        private ViewFactory $viewFactory,
        private string $configName = 'default',
        private string $inputName = 'captcha',
        ?LocalCaptchaVerifier $verifier = null,
    ) {
        $this->verifier = $verifier ?? new ImageVerifier;
    }

    public function available(): bool
    {
        return $this->verifier->available();
    }

    public function verify(): bool
    {
        return $this->verifier->verify($this->request, $this->inputName, $this->configName);
    }

    public function render(): string
    {
        if (! $this->available()) {
            return '';
        }

        return $this->viewFactory->make('captcha.local', [
            'name' => $this->inputName,
            'config' => $this->configName,
        ])->render();
    }

    public function errors(): array
    {
        return [];
    }

    public function getName(): string
    {
        return '로컬 이미지 CAPTCHA';
    }

    public function getDescription(): string
    {
        return '외부 서비스 없이 서버에서 생성한 이미지로 사용자 입력을 확인합니다.';
    }

    public function getInputName(): string
    {
        return $this->inputName;
    }
}
