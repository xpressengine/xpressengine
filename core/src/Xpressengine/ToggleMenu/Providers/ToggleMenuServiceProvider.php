<?php

/**
 * Class ToggleMenuServiceProvider
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @noinspection PhpMultipleClassDeclarationsInspection */

declare(strict_types=1);

namespace Xpressengine\ToggleMenu\Providers;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;
use Throwable;
use Xpressengine\Interception\Exceptions\ProxyGenerationException;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\ToggleMenu\Stores\ToggleMenuComponentStore;
use Xpressengine\ToggleMenu\Stores\ToggleMenuConfigStore;
use Xpressengine\ToggleMenu\ToggleMenuFactory;
use Xpressengine\ToggleMenu\ToggleMenuHandler;

/**
 * Class ToggleMenuServiceProvider
 *
 * ToggleMenu 도메인 서비스 바인딩을 담당하는 서비스 프로바이더다.
 *
 * @category    ToggleMenu
 * @package     Xpressengine\ToggleMenu\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ToggleMenuServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * ToggleMenu 도메인 서비스와 레거시 alias를 등록한다.
     */
    public function register(): void
    {
        $this->registerToggleMenuHandler();
        $this->registerAliases();
    }

    /**
     * 지연 로딩 시점에 제공하는 서비스 식별자 목록을 반환한다.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            ToggleMenuHandler::class,
            'xe.toggleMenu',
        ];
    }

    /**
     * interception proxy가 적용된 ToggleMenuHandler singleton을 등록한다.
     */
    private function registerToggleMenuHandler(): void
    {
        $this->app->singleton(
            ToggleMenuHandler::class,
            static fn (Application $application): ToggleMenuHandler => self::resolveToggleMenuHandler($application),
        );
    }

    /**
     * 레거시 문자열 접근 호환을 위해 컨테이너 alias를 등록한다.
     */
    private function registerAliases(): void
    {
        $this->app->alias(
            ToggleMenuHandler::class,
            'xe.toggleMenu',
        );
    }

    /**
     * interception proxy 생성을 시도하고, 실패하면 기본 구현으로 안전하게 대체한다.
     *
     * @throws BindingResolutionException
     * @throws Throwable
     */
    private static function resolveToggleMenuHandler(Application $application): ToggleMenuHandler
    {
        try {
            $interceptionHandler = $application->make(
                InterceptionHandler::class,
            );

            $proxyClass = $interceptionHandler->proxy(
                targetClass: ToggleMenuHandler::class,
                alias: 'ToggleMenu',
            );

            if (is_a($proxyClass, ToggleMenuHandler::class, allow_string: true)) {
                return self::makeToggleMenuHandler($proxyClass, $application);
            }
        } catch (ProxyGenerationException) {
            // Proxy 생성 실패 시 동작을 중단하지 않고 기본 ToggleMenuHandler로 대체한다.
        }

        return self::makeBaseToggleMenuHandler($application);
    }

    /**
     * proxy 생성이 불가능할 때 기본 ToggleMenuHandler 구현을 반환한다.
     *
     * @throws BindingResolutionException
     */
    private static function makeBaseToggleMenuHandler(Application $application): ToggleMenuHandler
    {
        return new ToggleMenuHandler(
            $application->make(ToggleMenuConfigStore::class),
            $application->make(ToggleMenuComponentStore::class),
            $application->make(ToggleMenuFactory::class),
        );
    }

    /**
     * proxy class-string으로부터 ToggleMenuHandler 인스턴스를 생성한다.
     *
     * @param class-string<ToggleMenuHandler> $proxyClass
     *
     * @throws BindingResolutionException
     */
    private static function makeToggleMenuHandler(string $proxyClass, Application $application): ToggleMenuHandler
    {
        return new $proxyClass(
            $application->make(ToggleMenuConfigStore::class),
            $application->make(ToggleMenuComponentStore::class),
            $application->make(ToggleMenuFactory::class),
        );
    }
}
