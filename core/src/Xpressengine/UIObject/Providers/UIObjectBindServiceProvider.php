<?php

/**
 * Class UIObjectBindServiceProvider
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Providers;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;
use Throwable;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\UIObject\Actions\RenderUIObjectAction;
use Xpressengine\UIObject\Actions\UIObjectErrorResponseAction;
use Xpressengine\UIObject\Blade\UIObjectBladeBridge;
use Xpressengine\UIObject\Stores\UIObjectAliasStore;
use Xpressengine\UIObject\Stores\UIObjectComponentStore;
use Xpressengine\UIObject\Stores\UIObjectErrorDisplayRatingStore;
use Xpressengine\UIObject\UIObjectFactory;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class UIObjectBindServiceProvider
 *
 * UIObject 런타임 바인딩과 레거시 alias를 등록한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectBindServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * UIObject 도메인에서 사용하는 container alias다.
     */
    private const string UI_OBJECT_ALIAS = 'xe.uiobject';

    /**
     * @var array<int, string>
     */
    private const array DEFAULT_PROVIDES = [
        UIObjectHandler::class,
        UIObjectFactory::class,
        UIObjectAliasStore::class,
        UIObjectComponentStore::class,
        UIObjectErrorDisplayRatingStore::class,
        UIObjectErrorResponseAction::class,
        RenderUIObjectAction::class,
        UIObjectBladeBridge::class,
        self::UI_OBJECT_ALIAS,
    ];

    /**
     * UIObject 도메인 핵심 binding을 등록한다.
     */
    public function register(): void
    {
        $this->registerStores();
        $this->registerBridge();
        $this->registerUIObjectHandler();
        $this->registerActions();
        $this->registerAliases();
    }

    /**
     * 지연 로딩 시점에 제공하는 서비스 식별자 목록을 반환한다.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return self::DEFAULT_PROVIDES;
    }

    /**
     * UIObject 도메인에서 사용되는 store를 singleton으로 등록한다.
     */
    private function registerStores(): void
    {
        $this->app->singleton(
            UIObjectAliasStore::class,
            static function (Application $app): UIObjectAliasStore {
                return new UIObjectAliasStore((array) $app->make('config')->get(
                    'xe.uiobject.aliases',
                    [],
                ));
            },
        );
        $this->app->singleton(UIObjectComponentStore::class);
        $this->app->singleton(UIObjectFactory::class);

        $this->app->singleton(
            UIObjectErrorDisplayRatingStore::class,
            static function (Application $application): UIObjectErrorDisplayRatingStore {
                $configuredDisplayRatings = $application->make(ConfigRepository::class)->get(
                    key: 'xe.uiobject.error.display_ratings',
                    default: [],
                );

                $configuredDisplayRatings = is_array($configuredDisplayRatings) ? $configuredDisplayRatings : [];

                return new UIObjectErrorDisplayRatingStore(
                    $application->make('xe.register'),
                    $configuredDisplayRatings,
                );
            },
        );
    }

    /**
     * Blade bridge를 singleton으로 등록한다.
     */
    private function registerBridge(): void
    {
        $this->app->singleton(UIObjectBladeBridge::class);
    }

    /**
     * interception proxy가 적용된 UIObjectHandler singleton을 등록한다.
     */
    private function registerUIObjectHandler(): void
    {
        $this->app->singleton(
            abstract: UIObjectHandler::class,
            concrete: static function (Application $application): UIObjectHandler {
                $uiObjectHandler = self::resolveUIObjectHandler(
                    $application,
                );

                // 설정 기반 초기 alias도 공개 진입점(setAlias)으로 주입해
                // 런타임 추가 alias와 동일한 bridge/event 동기화 경로를 사용한다.
                $uiObjectAliases = (array) $application->make('config')->get(
                    key: 'xe.uiobject.aliases',
                    default: [],
                );

                foreach ($uiObjectAliases as $uiObjectAlias => $uiObjectComponentId) {
                    $uiObjectHandler->setAlias($uiObjectAlias, $uiObjectComponentId);
                }

                return $uiObjectHandler;
            },
        );
    }

    /**
     * UIObject 출력 경계 action을 singleton으로 등록한다.
     */
    private function registerActions(): void
    {
        $this->app->singleton(
            UIObjectErrorResponseAction::class,
            static fn (Application $application): UIObjectErrorResponseAction => new UIObjectErrorResponseAction(
                $application->make(UIObjectErrorDisplayRatingStore::class),
                $application->make('auth')->guard(),
            ),
        );

        $this->app->singleton(
            RenderUIObjectAction::class,
            static fn (Application $application): RenderUIObjectAction => new RenderUIObjectAction(
                $application->make(UIObjectFactory::class),
                $application->make(UIObjectErrorResponseAction::class),
            ),
        );
    }

    /**
     * 레거시 문자열 접근 호환을 위해 컨테이너 alias를 등록한다.
     */
    private function registerAliases(): void
    {
        $this->app->alias(UIObjectHandler::class, self::UI_OBJECT_ALIAS);
    }

    /**
     * @throws BindingResolutionException
     */
    private static function resolveUIObjectHandler(Application $application): UIObjectHandler
    {
        $dispatcher = $application->bound(Dispatcher::class)
            ? $application->make(Dispatcher::class)
            : null;

        try {
            $interceptionHandler = $application->make(
                InterceptionHandler::class,
            );

            $proxyClass = $interceptionHandler->proxy(
                targetClass: UIObjectHandler::class,
                alias: 'UIObejct',
            );

            if (is_a($proxyClass, class: UIObjectHandler::class, allow_string: true)) {
                return new $proxyClass(
                    $application->make(UIObjectAliasStore::class),
                    $application->make(UIObjectComponentStore::class),
                    $application->make(UIObjectFactory::class),
                    $dispatcher,
                );
            }
        } catch (Throwable) {
            // Proxy 생성 실패는 정상 동작에 영향이 없도록 기본 핸들러로 안전하게 폴백합니다.
        }

        return new UIObjectHandler(
            $application->make(UIObjectAliasStore::class),
            $application->make(UIObjectComponentStore::class),
            $application->make(UIObjectFactory::class),
            $dispatcher,
        );
    }
}
