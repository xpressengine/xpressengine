<?php

/**
 * RegisterServiceProvider.php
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

use Exception;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Arr;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Register\Container;

/**
 * 전역 레지스트리 컨테이너를 애플리케이션 서비스로 등록한다.
 *
 * [책임과 범위]
 * - Register\Container를 클래스 기반 싱글톤으로 등록한다.
 * - 기존 `xe.register` 문자열 접근은 alias로 보존한다.
 * - 레지스트리 컨테이너가 인터셉션 프록시를 통과하도록 생성 경계를 유지한다.
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class RegisterServiceProvider extends ServiceProvider
{
    /**
     * 레지스트리 컨테이너 서비스를 컨테이너에 등록한다.
     *
     * @return void
     */
    public function register()
    {
        $this->registerContainer();
    }

    /**
     * Register\Container를 공식 서비스 키로 등록하고 레거시 문자열 키를 alias로 보존한다.
     *
     * @return void
     */
    private function registerContainer()
    {
        $this->app->singleton(Container::class, function ($app) {
            return $this->createContainer($app);
        });

        $this->app->alias(
            Container::class,
            'xe.register',
        );
    }

    /**
     * 인터셉션 프록시를 적용한 레지스트리 컨테이너 인스턴스를 생성한다.
     *
     * @throws Exception
     */
    private function createContainer(Application $app): Container
    {
        $container = $app[InterceptionHandler::class]->proxy(
            Container::class,
            'XeRegister',
        );

        return new $container(Arr::class);
    }
}
