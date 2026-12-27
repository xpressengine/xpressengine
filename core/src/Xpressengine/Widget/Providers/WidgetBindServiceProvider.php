<?php

/**
 * Class WidgetBindServiceProvider
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Providers;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Widget\Actions\RenderWidgetAction;
use Xpressengine\Widget\Actions\SerializeWidgetCodeAction;
use Xpressengine\Widget\Actions\WidgetBoxAction;
use Xpressengine\Widget\Actions\WidgetErrorResponseAction;
use Xpressengine\Widget\Factories\WidgetBoxGrantFactory;
use Xpressengine\Widget\Stores\WidgetBoxPermissionStore;
use Xpressengine\Widget\Stores\WidgetBoxPresenterStore;
use Xpressengine\Widget\Stores\WidgetComponentStore;
use Xpressengine\Widget\Stores\WidgetErrorDisplayRatingStore;
use Xpressengine\Widget\WidgetBoxHandler;
use Xpressengine\Widget\WidgetFactory;
use Xpressengine\Widget\WidgetHandler;
use Xpressengine\Widget\WidgetParser;
use Xpressengine\Widget\WidgetXmlSerializer;

/**
 * Class WidgetBindServiceProvider
 *
 * Widget 도메인의 bind/store/action 초기화를 담당한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBindServiceProvider extends ServiceProvider
{
    /**
     * 레거시 WidgetHandler container alias다.
     */
    private const string WIDGET_ALIAS = 'xe.widget';

    /**
     * 레거시 WidgetParser container alias다.
     */
    private const string WIDGET_PARSER_ALIAS = 'xe.widget.parser';

    /**
     * 레거시 WidgetBoxHandler container alias다.
     */
    private const string WIDGET_BOX_ALIAS = 'xe.widgetbox';

    /**
     * WidgetHandler interception proxy 이름이다.
     */
    private const string WIDGET_INTERCEPTION_NAME = 'XeWidget';

    /**
     * WidgetBoxHandler interception proxy 이름이다.
     */
    private const string WIDGET_BOX_INTERCEPTION_NAME = 'XeWidgetBox';

    /**
     * Widget 도메인 service graph를 등록한다.
     */
    public function register(): void
    {
        $this->registerStores();
        $this->registerActions();
        $this->registerWidgetHandler();
        $this->registerWidgetParser();
        $this->registerWidgetBoxHandler();
        $this->registerAliases();
    }

    /**
     * Widget 도메인 store/factory singleton을 등록한다.
     */
    private function registerStores(): void
    {
        $this->app->singleton(
            WidgetXmlSerializer::class,
            static fn (): WidgetXmlSerializer => new WidgetXmlSerializer,
        );

        $this->app->singleton(
            WidgetComponentStore::class,
            static fn (Application $application): WidgetComponentStore => new WidgetComponentStore(
                $application['xe.pluginRegister'],
            ),
        );

        $this->app->singleton(
            WidgetBoxGrantFactory::class,
            static fn (): WidgetBoxGrantFactory => new WidgetBoxGrantFactory,
        );

        $this->app->singleton(
            WidgetBoxPermissionStore::class,
            static fn (Application $application): WidgetBoxPermissionStore => new WidgetBoxPermissionStore(
                $application['xe.permission'],
                $application->make(WidgetBoxGrantFactory::class),
            ),
        );

        $this->app->singleton(
            WidgetBoxPresenterStore::class,
            static fn (Application $application): WidgetBoxPresenterStore => new WidgetBoxPresenterStore(
                $application['xe.register'],
            ),
        );

        $this->app->singleton(
            WidgetErrorDisplayRatingStore::class,
            static function (Application $application): WidgetErrorDisplayRatingStore {
                $configuredDisplayRatings = $application['config']->get(
                    'xe.widget.error.display_ratings',
                    [],
                );
                $configuredDisplayRatings = is_array($configuredDisplayRatings) ? $configuredDisplayRatings : [];

                return new WidgetErrorDisplayRatingStore(
                    $application['xe.register'],
                    $configuredDisplayRatings,
                );
            },
        );

        $this->app->singleton(
            WidgetFactory::class,
            static fn (Application $application): WidgetFactory => new WidgetFactory(
                $application->make(WidgetComponentStore::class),
                $application,
            ),
        );
    }

    /**
     * Widget action singleton을 등록한다.
     */
    private function registerActions(): void
    {
        $this->app->singleton(
            WidgetBoxAction::class,
            static fn (Application $application): WidgetBoxAction => new WidgetBoxAction(
                $application->make(WidgetBoxPermissionStore::class),
            ),
        );

        $this->app->singleton(
            RenderWidgetAction::class,
            static fn (Application $application): RenderWidgetAction => new RenderWidgetAction(
                $application->make(WidgetFactory::class),
            ),
        );

        $this->app->singleton(
            SerializeWidgetCodeAction::class,
            static fn (Application $application): SerializeWidgetCodeAction => new SerializeWidgetCodeAction(
                $application->make(WidgetFactory::class),
                $application->make(WidgetXmlSerializer::class),
            ),
        );

        $this->app->singleton(
            WidgetErrorResponseAction::class,
            static fn (Application $application): WidgetErrorResponseAction => new WidgetErrorResponseAction(
                $application->make(ExceptionHandler::class),
                $application['view'],
                $application->make(WidgetErrorDisplayRatingStore::class),
            ),
        );
    }

    /**
     * WidgetHandler singleton을 interception proxy로 등록한다.
     */
    private function registerWidgetHandler(): void
    {
        $this->app->singleton(
            WidgetHandler::class,
            function (Application $application): WidgetHandler {
                $proxyClass = $this->resolveProxyClass(
                    application: $application,
                    targetClass: WidgetHandler::class,
                    interceptionName: self::WIDGET_INTERCEPTION_NAME,
                );

                return new $proxyClass(
                    $application->make(WidgetFactory::class),
                    $application->make(RenderWidgetAction::class),
                    $application->make(SerializeWidgetCodeAction::class),
                    $application->make(WidgetErrorResponseAction::class),
                    $application->make(WidgetXmlSerializer::class),
                    $application['auth']->guard(),
                );
            },
        );
    }

    /**
     * WidgetParser singleton을 등록한다.
     */
    private function registerWidgetParser(): void
    {
        $this->app->singleton(
            WidgetParser::class,
            static fn (Application $application): WidgetParser => new WidgetParser(
                $application->make(RenderWidgetAction::class),
                $application->make(WidgetErrorResponseAction::class),
            ),
        );
    }

    /**
     * WidgetBoxHandler singleton을 interception proxy로 등록한다.
     */
    private function registerWidgetBoxHandler(): void
    {
        $this->app->singleton(
            WidgetBoxHandler::class,
            function (Application $application): WidgetBoxHandler {
                $proxyClass = $this->resolveProxyClass(
                    application: $application,
                    targetClass: WidgetBoxHandler::class,
                    interceptionName: self::WIDGET_BOX_INTERCEPTION_NAME,
                );

                return new $proxyClass(
                    $application->make(WidgetBoxAction::class),
                    $application->make(WidgetBoxPresenterStore::class),
                );
            },
        );
    }

    /**
     * 레거시 alias 이름을 유지한다.
     */
    private function registerAliases(): void
    {
        $this->app->alias(WidgetHandler::class, self::WIDGET_ALIAS);
        $this->app->alias(WidgetParser::class, self::WIDGET_PARSER_ALIAS);
        $this->app->alias(WidgetBoxHandler::class, self::WIDGET_BOX_ALIAS);
    }

    /**
     * interception proxy class-string을 해석하고 실패하면 원본 handler class로 되돌린다.
     *
     * @param class-string $targetClass
     *
     * @return class-string
     */
    private function resolveProxyClass(Application $application, string $targetClass, string $interceptionName): string
    {
        $normalizedInterceptionName = trim($interceptionName);

        if ($normalizedInterceptionName === '') {
            return $targetClass;
        }

        $proxyClass = $application['xe.interception']->proxy(
            $targetClass,
            $normalizedInterceptionName,
        );
        $normalizedProxyClass = $this->normalizeProxyClass($proxyClass, $targetClass);

        return $normalizedProxyClass ?? $targetClass;
    }

    /**
     * interception component가 반환한 proxy 후보가 target class 계약을 만족하는지 확인한다.
     *
     * @param class-string $targetClass
     *
     * @return class-string|null
     */
    private function normalizeProxyClass(mixed $proxyClass, string $targetClass): ?string
    {
        if (! is_string($proxyClass)) {
            return null;
        }

        $normalizedProxyClass = ltrim(trim($proxyClass), '\\');

        if ($normalizedProxyClass === '' || ! is_a($normalizedProxyClass, $targetClass, true)) {
            return null;
        }

        return $normalizedProxyClass;
    }
}
