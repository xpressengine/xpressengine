<?php

/**
 * Class SupportedCaptchaDriverStore
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @noinspection DuplicatedCode */

declare(strict_types=1);

namespace Xpressengine\Captcha\Stores;

use SensitiveParameter;
use Xpressengine\Captcha\CaptchaManager;

/**
 * Class SupportedCaptchaDriverStore
 *
 * 현재 런타임에서 지원 가능한 CAPTCHA 드라이버 목록을 계산한다.
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SupportedCaptchaDriverStore
{
    public function __construct(
        private CaptchaManager $captchaManager,
    ) {
    }

    /**
     * 현재 지원 가능한 드라이버 이름 목록을 반환한다.
     *
     * @return list<string>
     */
    public function supportedDriverNames(): array
    {
        // 최신 매니저는 자체 지원 목록을 제공하므로, 있으면 그대로 위임해 하위 호환을 유지한다.
        return $this->captchaManager->supportedDriverNames();
    }

    /**
     * 지정한 드라이버가 현재 지원 범위에 포함되는지 확인한다.
     */
    public function supportsDriver(string $driverName): bool
    {
        return in_array($driverName, $this->supportedDriverNames(), true);
    }

    /**
     * 지원하지 않는 드라이버 설정을 제거한 뒤 반환한다.
     *
     * @param array<string, array<string, mixed>> $driverConfigs
     *
     * @return array<string, array<string, mixed>>
     */
    public function filterDriverConfigs(#[SensitiveParameter] array $driverConfigs): array
    {
        return array_intersect_key(
            $driverConfigs,
            array_flip($this->supportedDriverNames()),
        );
    }
}
