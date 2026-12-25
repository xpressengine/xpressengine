<?php

/**
 * Class InterceptionServiceProvider
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Providers;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Foundation\Application;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Proxy\Loaders\FileLoader;
use Xpressengine\Interception\Proxy\Pipes\ClassPipe;
use Xpressengine\Interception\Proxy\Pipes\MethodDefinitionPipe;
use Xpressengine\Interception\Proxy\ProxyGenerator;

/**
 * Class InterceptionServiceProvider
 *
 * Interception 런타임 조립을 애플리케이션 컨테이너에 연결한다.
 *
 * - `InterceptionHandler`의 기본 의존성 조합을 singleton으로 등록한다.
 * - advisor alias 설정과 프록시 생성기를 같은 바인딩 경계에서 조립한다.
 * - 레거시 문자열 진입점 `xe.interception`을 같은 인스턴스로 노출한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InterceptionServiceProvider extends ServiceProvider
{
    /**
     * Advisor 저장소와 프록시 생성기 조합을 기본 Interception 서비스로 등록한다.
     */
    public function register(): void
    {
        $this->app->singleton(
            function (Application $application): InterceptionHandler {
                /** @var ConfigRepository $configRepository */
                $configRepository = $application->make(
                    ConfigRepository::class,
                );

                return new InterceptionHandler(
                    new AdvisorRegistry(
                        $this->resolveAliases($configRepository),
                    ),
                    new ProxyGenerator(
                        new FileLoader(
                            $application->proxiesPath(),
                            checkFileTime: true,
                        ),
                        [
                            new ClassPipe(),
                            new MethodDefinitionPipe(),
                        ],
                    ),
                );
            },
        );

        $this->app->alias(InterceptionHandler::class, 'xe.interception');
    }

    /**
     * 설정 저장소에서 interception alias 목록만 추려낸다.
     *
     * @return array<string, string>
     */
    private function resolveAliases(ConfigRepository $configRepository): array
    {
        $aliases = $configRepository->get('xe.interception.aliases', []);

        if (! is_array($aliases)) {
            return [];
        }

        // alias 설정은 mixed 입력을 허용하므로, 컨테이너 바인딩 전에 문자열 키/값 쌍만 남겨 반환 계약을 맞춘다.
        /** @var array<string, string> $resolved */
        $resolved = array_filter(
            $aliases,
            static fn (mixed $class, mixed $alias): bool => is_string($alias) && is_string($class),
            ARRAY_FILTER_USE_BOTH,
        );

        return $resolved;
    }
}
