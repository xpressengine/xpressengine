<?php

/**
 * Class CaptchaManager
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha;

use GuzzleHttp\Client;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Manager;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Xpressengine\AppConfig\Stores\DebugConfigStore;
use Xpressengine\Captcha\Contracts\LocalCaptchaVerifier;
use Xpressengine\Captcha\Drivers\GoogleRecaptcha;
use Xpressengine\Captcha\Drivers\LocalCaptcha;
use Xpressengine\Captcha\Drivers\NaverCaptcha;
use Xpressengine\Captcha\Exceptions\InvalidDriverException;
use Xpressengine\Captcha\Exceptions\MissingConfigurationException;
use Xpressengine\Captcha\Stores\CaptchaRuntimeConfigStore;
use Xpressengine\Presenter\Html\FrontendHandler;

/**
 * Class CaptchaManager
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class CaptchaManager extends Manager
{
    public function createGoogleDriver(): GoogleRecaptcha
    {
        $googleConfig = $this->resolveDriverConfig('google');
        $siteKey = $this->resolveRequiredConfigString(config: $googleConfig, key: 'siteKey', driverName: 'google');
        $secretKey = $this->resolveRequiredConfigString(config: $googleConfig, key: 'secretKey', driverName: 'google');

        return new GoogleRecaptcha(
            $siteKey,
            $secretKey,
            $this->container->make('request'),
            $this->container->make(FrontendHandler::class),
        );
    }

    public function createLocalDriver(): LocalCaptcha
    {
        $localConfig = $this->resolveDriverConfig('local');
        $configName = $localConfig['config'] ?? 'default';
        $inputName = $localConfig['input'] ?? 'captcha';
        $localCaptchaVerifier = $this->container->bound(LocalCaptchaVerifier::class)
            ? $this->container->make(LocalCaptchaVerifier::class)
            : null;

        return new LocalCaptcha(
            $this->container->make('request'),
            $this->container->make(Factory::class),
            $configName,
            $inputName,
            $localCaptchaVerifier,
        );
    }

    public function createNaverDriver(): NaverCaptcha
    {
        $naverConfig = $this->resolveDriverConfig('naver');
        $clientId = $this->resolveRequiredConfigString(config: $naverConfig, key: 'clientId', driverName: 'naver');
        $clientSecret = $this->resolveRequiredConfigString(config: $naverConfig, key: 'clientSecret', driverName: 'naver');
        $timeout = $naverConfig['timeout'] ?? 0;

        return new NaverCaptcha(
            $clientId,
            $clientSecret,
            $this->container->make('request'),
            $this->container->make(Factory::class),
            new Client([
                'timeout' => $timeout,
                'allow_redirects' => false,
            ]),
        );
    }

    public function getDefaultDriver(): string
    {
        $name = $this->configStore()->defaultDriverName();

        if ($name === null) {
            throw new MissingConfigurationException;
        }

        return $name;
    }

    public function setDefaultDriver(string $driverName): void
    {
        if (! $this->supportsDriver($driverName)) {
            throw new InvalidDriverException($driverName);
        }

        $this->configStore()->setDefaultDriverName($driverName);
    }

    public function verify(?string $driverName = null): bool
    {
        return $this->resolveDriver($driverName)->verify();
    }

    public function render(?string $driverName = null): string
    {
        return $this->resolveDriver($driverName)->render();
    }

    public function available(?string $driverName = null): bool
    {
        try {
            return $this->resolveDriver($driverName)->available();
        } catch (InvalidDriverException|MissingConfigurationException|RuntimeException $exception) {
            if ($this->container->make(DebugConfigStore::class)->isDebugEnabled()) {
                throw $exception;
            }

            return false;
        }
    }

    public function errors(?string $driverName = null): array
    {
        return $this->resolveDriver($driverName)->errors();
    }

    public function supportsDriver(string $driverName): bool
    {
        return in_array($driverName, $this->supportedDriverNames(), strict: true);
    }

    public function supportedDriverNames(): array
    {
        $customDrivers = array_keys($this->customCreators);
        $drivers = array_merge($this->builtInDriverNames(), $customDrivers);
        sort($drivers);

        return array_values(array_unique($drivers));
    }

    protected function resolveDriverConfig(string $driverName): array
    {
        $config = $this->configStore()->resolveDriverConfig($driverName);

        if ($config === []) {
            throw new MissingConfigurationException($driverName);
        }

        return $config;
    }

    private function resolveRequiredConfigString(array $config, string $key, string $driverName): string
    {
        $value = $config[$key] ?? null;

        if (! is_string($value) || $value === '') {
            throw new MissingConfigurationException($driverName);
        }

        return $value;
    }

    private function resolveDriver(?string $driverName)
    {
        try {
            $driver = $this->driver($driverName);
        } catch (InvalidArgumentException $exception) {
            throw new InvalidDriverException($driverName, $exception->getCode(), previous: $exception);
        }

        return $driver;
    }

    private function builtInDriverNames(): array
    {
        $driverMethods = array_filter(
            get_class_methods($this),
            static fn (string $method): bool => $method !== 'createDriver'
                && str_starts_with($method, 'create')
                && str_ends_with($method, 'Driver'),
        );
        $driverNames = array_map(
            fn (string $method): string => Str::snake($this->resolveBuiltInDriverName($method)),
            $driverMethods,
        );

        return array_values($driverNames);
    }

    private function resolveBuiltInDriverName(string $method): string
    {
        if (preg_match('/^create(.+)Driver$/', $method, $matches) !== 1) {
            return $method;
        }

        return $matches[1];
    }

    private function configStore(): CaptchaRuntimeConfigStore
    {
        return $this->container->make(CaptchaRuntimeConfigStore::class);
    }
}
