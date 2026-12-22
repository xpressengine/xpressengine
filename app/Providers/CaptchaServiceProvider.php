<?php

/**
 * CaptchaServiceProvider.php
 *
 * PHP version 7
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Providers;

use App\UIObjects\Captcha\CaptchaUIObject;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Interception\InterceptionHandler;

/**
 * Class CaptchaServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class CaptchaServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application events.
     *
     * @return void
     */
    public function boot()
    {
        $this->app['xe.pluginRegister']->add(CaptchaUIObject::class);
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(CaptchaManager::class, function ($app) {
            return $this->createCaptchaManager($app);
        });

        $this->app->alias(CaptchaManager::class, 'xe.captcha');
    }

    private function createCaptchaManager(Application $app): CaptchaManager
    {
        $proxyClass = $app[InterceptionHandler::class]->proxy(CaptchaManager::class, 'Captcha');

        // 드라이버가 생성될 때 현재 요청을 가져오도록 컨테이너를 전달한다.
        return new $proxyClass($app);
    }
}
