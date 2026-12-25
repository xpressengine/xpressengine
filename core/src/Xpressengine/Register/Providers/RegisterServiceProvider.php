<?php

/**
 * Class RegisterServiceProvider
 *
 * @category    Register
 * @package     Xpressengine\Register\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Register\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Interception\Exceptions\ProxyGenerationException;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Register\Container;

/**
 * Class RegisterServiceProvider
 *
 * Register 도메인 서비스 바인딩을 담당하는 서비스 프로바이더다.
 *
 * @category    Register
 * @package     Xpressengine\Register\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegisterServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * Register 도메인 서비스 바인딩과 alias 등록을 수행한다.
     */
    public function register(): void
    {
        $this->registerContainer();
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
            Container::class,
            'xe.register',
        ];
    }

    /**
     * interception proxy가 적용된 Register Container singleton을 등록한다.
     */
    private function registerContainer(): void
    {
        $this->app->singleton(
            static function (Application $application): Container {
                try {
                    $interception = $application->make(
                        InterceptionHandler::class,
                    );

                    $proxyClass = $interception->proxy(
                        Container::class,
                        'XeRegister',
                    );

                    return new $proxyClass();
                } catch (ProxyGenerationException) {

                    // 프록시 생성 실패 시에도 레지스트리 서비스 자체는 정상 제공한다.
                    return new Container();
                }
            },
        );
    }

    /**
     * 레거시 문자열 접근 호환을 위해 컨테이너 alias를 등록한다.
     */
    private function registerAliases(): void
    {
        $this->app->alias(Container::class, 'xe.register');
    }
}
