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
    /**
     * Create google reCAPTCHA driver
     *
     * @return GoogleReCaptcha
     */
    public function createGoogleDriver()
    {
        $config = $this->getConfig('google');

        return new GoogleRecaptcha(
            $config['siteKey'],
            $config['secret'],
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

        return new NaverCaptcha(
            $config['clientId'],
            $config['secret'],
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
        return $this->config->get('captcha.driver');
    }

    /**
     * Set the default captcha driver name.
     *
     * @param string $name driver name
     * @return void
     */
    public function setDefaultDriver($name)
    {
        $this->config->set('captcha.driver', $name);
    }

    /**
     * Returns api config
     *
     * @param string $driver driver name
     * @return array
     */
    protected function getConfig($driver)
    {
        $apis = $this->config->get('captcha.apis');

        return $apis[$driver];
    }
}
