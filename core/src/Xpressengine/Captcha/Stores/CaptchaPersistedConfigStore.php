<?php

/**
 * Class CaptchaPersistedConfigStore
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Stores;

use SensitiveParameter;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager as ConfigStore;

/**
 * Class CaptchaPersistedConfigStore
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class CaptchaPersistedConfigStore
{
    private const string CONFIG_GROUP = 'captcha';

    private const string DEFAULT_DRIVER_KEY = 'driver';

    private const string DRIVER_APIS_KEY = 'apis';

    public function __construct(
        private ConfigStore $configStore,
    ) {
    }

    public function loadCaptchaConfig(): array
    {
        $captchaConfig = $this->loadCaptchaConfigEntity();
        $payload = $captchaConfig->getPureAll();

        return [
            self::DEFAULT_DRIVER_KEY => $this->extractDefaultDriverName($payload),
            self::DRIVER_APIS_KEY => $this->extractDriverConfigs($payload),
        ];
    }

    public function loadDriverConfigs(): array
    {
        return $this->loadCaptchaConfig()[self::DRIVER_APIS_KEY];
    }

    public function persistCaptchaConfig(#[SensitiveParameter] array $captchaConfig): void
    {
        $this->configStore->set(self::CONFIG_GROUP, [
            self::DEFAULT_DRIVER_KEY => $this->extractDefaultDriverName($captchaConfig),
            self::DRIVER_APIS_KEY => $this->extractDriverConfigs($captchaConfig),
        ]);
    }

    private function loadCaptchaConfigEntity(): ConfigEntity
    {
        return $this->configStore->getOrNew(self::CONFIG_GROUP);
    }

    private function extractDefaultDriverName(#[SensitiveParameter] array $payload): ?string
    {
        $driverName = $payload[self::DEFAULT_DRIVER_KEY] ?? null;

        // null inherits the environment; an empty string explicitly disables the default.
        if (! is_string($driverName)) {
            return null;
        }

        return $driverName;
    }

    private function extractDriverConfigs(#[SensitiveParameter] array $payload): array
    {
        $driverConfigs = $payload[self::DRIVER_APIS_KEY] ?? [];

        if (! is_array($driverConfigs)) {
            return [];
        }

        $normalizedDriverConfigs = [];

        foreach ($driverConfigs as $driverName => $driverConfig) {
            if (! is_string($driverName) || ! is_array($driverConfig)) {
                continue;
            }

            $normalizedDriverConfigs[$driverName] = $driverConfig;
        }

        return $normalizedDriverConfigs;
    }
}
