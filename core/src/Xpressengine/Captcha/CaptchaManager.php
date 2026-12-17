<?php

/**
 * This file is captcha manager.
 *
 * PHP version 7
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Captcha;

use Illuminate\Support\Manager;
use Xpressengine\Captcha\Services\GoogleRecaptcha;
use Xpressengine\Captcha\Services\NaverCaptcha;
use Xpressengine\Captcha\Services\LocalCaptcha;
use Xpressengine\Captcha\Exceptions\ConfigurationNotExistsException;

/**
 * Class CaptchaManager
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class CaptchaManager extends Manager
{
    protected $defaultDriverOverride;

    /**
     * Create google reCAPTCHA driver
     *
     * @return GoogleReCaptcha
     */
    public function createGoogleDriver()
    {
        $config = $this->getConfig('google');
        $secret = $config['secret'] ?? $config['secretKey'] ?? null;
        if (! is_string($config['siteKey'] ?? null) || $config['siteKey'] === ''
            || ! is_string($secret) || $secret === '') {
            throw new ConfigurationNotExistsException;
        }

        return new GoogleRecaptcha(
            $config['siteKey'],
            $secret,
            $this->container->make('request'),
            $this->container->make('xe.frontend'),
        );
    }

    /**
     * Create google reCAPTCHA driver
     *
     * @return NaverCaptcha
     */
    public function createNaverDriver()
    {
        $config = $this->getConfig('naver');
        $secret = $config['secret'] ?? $config['clientSecret'] ?? null;
        if (! is_string($config['clientId'] ?? null) || $config['clientId'] === ''
            || ! is_string($secret) || $secret === '') {
            throw new ConfigurationNotExistsException;
        }

        return new NaverCaptcha(
            $config['clientId'],
            $secret,
            $this->container->make('request'),
            $this->container->make('xe.frontend'),
            $this->container->make('view'),
            isset($config['timeout']) ? $config['timeout'] : 0,
        );
    }

    /**
     * Get the default captcha driver name.
     *
     * @return string
     */
    public function getDefaultDriver()
    {
        if ($this->defaultDriverOverride !== null) {
            return $this->defaultDriverOverride;
        }

        $driver = $this->container->make('config')->get('captcha.driver');
        return $this->container->bound('xe.config')
            ? $this->container->make('xe.config')->getVal('captcha.driver', $driver)
            : $driver;
    }

    /**
     * Set the default captcha driver name.
     *
     * @param string $name driver name
     * @return void
     */
    public function setDefaultDriver($name)
    {
        $this->defaultDriverOverride = $name;
        $this->container->make('config')->set('captcha.driver', $name);
    }

    public function createLocalDriver()
    {
        $config = $this->getConfig('local');

        return new LocalCaptcha(
            $this->container->make('request'),
            $this->container->make('view'),
            $config['config'] ?? $config['configName'] ?? 'default',
            $config['input'] ?? $config['inputName'] ?? 'captcha',
            $this->container->bound(\Xpressengine\Captcha\Contracts\LocalCaptchaVerifier::class)
                ? $this->container->make(\Xpressengine\Captcha\Contracts\LocalCaptchaVerifier::class)
                : new \Xpressengine\Captcha\Support\LocalCaptchaVerifier,
        );
    }

    public function verify(?string $driverName = null): bool
    {
        return $this->driver($driverName)->verify();
    }

    public function render(?string $driverName = null): string
    {
        return $this->driver($driverName)->render();
    }

    public function errors(?string $driverName = null): array
    {
        return $this->driver($driverName)->errors();
    }

    public function getInputName(?string $driverName = null): string
    {
        return $this->driver($driverName)->getInputName();
    }

    public function available(?string $driverName = null): bool
    {
        try {
            return $this->driver($driverName)->available();
        } catch (ConfigurationNotExistsException|\InvalidArgumentException|\RuntimeException $error) {
            if ($this->container->make('config')->get('app.debug', false)) {
                throw $error;
            }

            return false;
        }
    }

    public function supportedDriverNames(): array
    {
        $names = array_keys($this->customCreators);
        foreach (get_class_methods($this) as $method) {
            if ($method !== 'createDriver' && preg_match('/^create(.+)Driver$/', $method, $match)) {
                $names[] = \Illuminate\Support\Str::snake($match[1]);
            }
        }
        $names = array_values(array_unique($names));
        sort($names);

        return $names;
    }

    public function supportsDriver(string $driverName): bool
    {
        return in_array($driverName, $this->supportedDriverNames(), true);
    }

    /**
     * Returns api config
     *
     * @param string $driver driver name
     * @return array
     */
    protected function getConfig($driver)
    {
        $config = $this->container->make('config');
        $values = $config->get('captcha.apis.'.$driver, $config->get('captcha.'.$driver, []));
        $values = is_array($values) ? $values : [];
        if ($this->container->bound('xe.config')) {
            $stored = $this->container->make('xe.config');
            foreach (['captcha.apis.'.$driver, 'captcha.'.$driver] as $key) {
                $override = $stored->getVal($key, []);
                if (is_array($override)) {
                    $values = array_replace($values, $override);
                }
            }
        }

        return $values;
    }
}
