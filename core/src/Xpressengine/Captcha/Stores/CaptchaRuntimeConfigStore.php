<?php

/**
 * Class CaptchaRuntimeConfigStore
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

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use SensitiveParameter;

/**
 * Class CaptchaRuntimeConfigStore
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class CaptchaRuntimeConfigStore
{
    public const string CONFIG_NAME = 'captcha';

    public function __construct(
        private ConfigRepository $config,
    ) {
    }

    public function load(): array
    {
        return [
            'driver' => $this->defaultDriverName(),
            'apis' => $this->resolveDriverConfigs(),
        ];
    }

    public function resolveDriverConfig(string $driverName): array
    {
        $driverConfigs = $this->resolveDriverConfigs();
        $driverConfig = $driverConfigs[$driverName] ?? null;

        if (is_array($driverConfig)) {
            return $driverConfig;
        }

        return [];
    }

    public function resolveDriverConfigs(): array
    {
        $apis = $this->config->get($this->runtimeKey('apis'), []);

        return is_array($apis) ? $apis : [];
    }

    public function defaultDriverName(): ?string
    {
        $name = $this->config->get($this->runtimeKey('driver'));

        if (
            ! is_string($name)
            || $name === ''
            || in_array($name, [
                'gd',
                'imagick',
            ], true)
        ) {
            return null;
        }

        return $name;
    }

    public function setDefaultDriverName(string $driverName): void
    {
        $this->config->set($this->runtimeKey('driver'), $driverName);
    }

    public function setDriverConfigs(#[SensitiveParameter] array $driverConfigs): void
    {
        $this->config->set($this->runtimeKey('apis'), $driverConfigs);
    }

    public function mergeDriverConfigs(#[SensitiveParameter] array $driverConfigs): void
    {
        $values = $this->normalizeDriverConfigs($driverConfigs);

        if ($values !== []) {
            $this->setDriverConfigs(array_replace_recursive(
                $this->resolveDriverConfigs(),
                $values,
            ));
        }
    }

    private function runtimeKey(string $name): string
    {
        return ($this->config->has('captcha.xe') ? 'captcha.xe.' : 'captcha.').$name;
    }

    private function normalizeDriverConfigs(#[SensitiveParameter] array $driverConfigs): array
    {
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
