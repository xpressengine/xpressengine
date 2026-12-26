<?php

/**
 * Class ThemeBindServiceProvider
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Providers;

use Illuminate\Container\Container as ContainerContainer;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Register\Container;
use Xpressengine\Theme\Actions\RenderSettingThemeAction;
use Xpressengine\Theme\Actions\RenderThemeAction;
use Xpressengine\Theme\Actions\ResolveAssignedThemeAction;
use Xpressengine\Theme\Actions\ResolveThemeAction;
use Xpressengine\Theme\Actions\ThemeErrorResponseAction;
use Xpressengine\Theme\Actions\ThemeSettingFileAction;
use Xpressengine\Theme\Actions\ThemeSettingsAction;
use Xpressengine\Theme\Constructs\AbstractTheme as ConstructsAbstractTheme;
use Xpressengine\Theme\Exceptions\ThemeInvalidException;
use Xpressengine\Theme\Services\ThemeSettingsActionService;
use Xpressengine\Theme\Stores\SiteThemeConfigStore;
use Xpressengine\Theme\Stores\ThemeComponentStore;
use Xpressengine\Theme\Stores\ThemeConfigStore;
use Xpressengine\Theme\Stores\ThemeEntityCacheStore;
use Xpressengine\Theme\Stores\ThemeErrorDisplayRatingStore;
use Xpressengine\Theme\Stores\ThemeInstanceHierarchyStore;
use Xpressengine\Theme\Stores\ThemeInstanceStore;
use Xpressengine\Theme\Stores\ThemeSelectionStore;
use Xpressengine\Theme\ThemeEntityFactory;
use Xpressengine\Theme\ThemeFactory;
use Xpressengine\Theme\ThemeHandler;

/**
 * Class ThemeBindServiceProvider
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeBindServiceProvider extends ServiceProvider implements DeferrableProvider
{
    private const string THEME_ALIAS = 'xe.theme';

    private const string THEME_INTERCEPTION_NAME = 'XeTheme';

    private const array SINGLETONS = [
        ThemeComponentStore::class,
        ThemeConfigStore::class,
        SiteThemeConfigStore::class,
        ThemeInstanceHierarchyStore::class,
        ThemeInstanceStore::class,
        ThemeFactory::class,
        ThemeEntityFactory::class,
        ResolveThemeAction::class,
        ResolveAssignedThemeAction::class,
        ThemeSettingFileAction::class,
        ThemeSettingsAction::class,
        ThemeSettingsActionService::class,
    ];

    public function provides(): array
    {
        return [
            ...self::SINGLETONS,
            ThemeEntityCacheStore::class,
            ThemeErrorDisplayRatingStore::class,
            ThemeSelectionStore::class,
            ThemeErrorResponseAction::class,
            RenderSettingThemeAction::class,
            RenderThemeAction::class,
            ThemeHandler::class,
            self::THEME_ALIAS,
        ];
    }

    public function register(): void
    {
        $this->registerStores();
        $this->registerThemeHandler();
        $this->registerAliases();
        $this->bindRequestRebind();
    }

    private function registerStores(): void
    {
        foreach (self::SINGLETONS as $class) {
            $this->app->singleton($class);
        }
        $this->app->singleton(ThemeEntityCacheStore::class, static fn ($app) => new ThemeEntityCacheStore(
            $app->storagePath('app/theme/views'),
            $app['files'],
        ));
        $this->app->singleton(
            ThemeErrorDisplayRatingStore::class,
            static function ($app) {
                $ratings = $app['config']->get('xe.theme.error.display_ratings', []);

                return new ThemeErrorDisplayRatingStore(
                    $app[Container::class],
                    is_array($ratings) ? $ratings : [],
                );
            },
        );
        $this->app->singleton(
            ThemeSelectionStore::class,
            static function ($app) {
                $class = self::resolveBlankThemeComponentClass($app);

                return new ThemeSelectionStore($class::getId());
            },
        );
        $this->app->singleton(ThemeErrorResponseAction::class, static fn ($app) => new ThemeErrorResponseAction(
            $app->make(ExceptionHandler::class),
            $app['view'],
            $app->make(ThemeErrorDisplayRatingStore::class),
        ));
        $this->app->singleton(RenderSettingThemeAction::class, static fn ($app) => new RenderSettingThemeAction(
            $app->make(ResolveThemeAction::class),
            $app->make(ThemeErrorResponseAction::class),
            $app->make(AuthFactory::class)->guard(),
        ));
        $this->app->singleton(RenderThemeAction::class, static fn ($app) => new RenderThemeAction(
            $app->make(ThemeHandler::class),
            $app->make(ThemeErrorResponseAction::class),
            $app->make(AuthFactory::class)->guard(),
        ));
    }

    private function registerThemeHandler(): void
    {
        $this->app->singleton(
            ThemeHandler::class,
            static function ($app) {
                $proxy = $app[InterceptionHandler::class]->proxy(
                    targetClass: ThemeHandler::class,
                    alias: self::THEME_INTERCEPTION_NAME,
                );

                return $app->build($proxy);
            },
        );
    }

    private function registerAliases(): void
    {
        $this->app->alias(ThemeHandler::class, self::THEME_ALIAS);
    }

    private function bindRequestRebind(): void
    {
        /** @var Application&ContainerContainer $container */
        $container = $this->app;
        $container->rebinding('request', static function ($app): void {
            if ($app->resolved(ThemeSelectionStore::class)) {
                $app[ThemeSelectionStore::class]->clear();
            }

            if ($app->resolved(ThemeEntityCacheStore::class)) {
                $app[ThemeEntityCacheStore::class]->clear();
            }
        });
    }

    private static function resolveBlankThemeComponentClass(Application $app): string
    {
        $class = $app->make('config')->get('xe.theme.blank');

        if (! is_string($class) || ! is_subclass_of($class, ConstructsAbstractTheme::class)) {
            throw ThemeInvalidException::componentClass($class);
        }

        return $class;
    }
}
