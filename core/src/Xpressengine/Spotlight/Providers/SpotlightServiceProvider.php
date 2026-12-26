<?php

/**
 * Class SpotlightServiceProvider
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight\Providers;

use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;
use Stringable;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Foundation\Application;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Menu\Models\Menu;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Permission\Instance;
use Xpressengine\Plugins\Board\Components\Modules\BoardModule;
use Xpressengine\Settings\SettingsHandler;
use Xpressengine\Settings\SettingsMenu;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Spotlight\Importers\ArrayImporter;
use Xpressengine\Spotlight\Importers\BoardCommentImporter;
use Xpressengine\Spotlight\Importers\BoardModuleImporter;
use Xpressengine\Spotlight\Importers\MenuImporter;
use Xpressengine\Spotlight\Importers\MenuItemImporter;
use Xpressengine\Spotlight\Importers\SettingsMenuImporter;
use Xpressengine\Spotlight\Services\SpotlightService;
use Xpressengine\Spotlight\SpotlightContainer;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class SpotlightServiceProvider
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightServiceProvider extends ServiceProvider implements DeferrableProvider
{
    private const array IMPORTERS = [
        ArrayImporter::KEY => ArrayImporter::class,
        MenuImporter::KEY => MenuImporter::class,
        MenuItemImporter::KEY => MenuItemImporter::class,
        SettingsMenuImporter::KEY => SettingsMenuImporter::class,
    ];

    public function register(): void
    {
        $this->registerSpotlightContainer();
        $this->registerSpotlightService();
        $this->registerSiteMapEntities();
        $this->registerSettingsMenuEntities();
    }

    public function provides(): array
    {
        return [
            SpotlightService::class,
            SpotlightContainer::class,
        ];
    }

    private function registerSpotlightContainer(): void
    {
        // Neither an indexed container nor a service capturing one is shared
        // between resolutions in potentially different authentication/site contexts.
        $this->app->bind(
            SpotlightContainer::class,
            static function (Application $application): SpotlightContainer {
                $container = new SpotlightContainer($application->make(LoggerInterface::class));

                foreach (self::IMPORTERS as $key => $class) {
                    $container->addImporter($key, $application->make($class));
                }

                if (class_exists(BoardModule::class)) {
                    $container->addImporter(
                        BoardModuleImporter::KEY,
                        $application->make(BoardModuleImporter::class),
                    );
                    $container->addImporter(
                        BoardCommentImporter::KEY,
                        $application->make(BoardCommentImporter::class),
                    );
                }

                return $container;
            },
        );
    }

    private function registerSpotlightService(): void
    {
        $this->app->bind(
            SpotlightService::class,
            static fn (Application $application): SpotlightService => new SpotlightService($application->make(SpotlightContainer::class)),
        );
    }

    private function authenticatedAdministrator(Application $application): ?UserInterface
    {
        $guard = $application->make('auth')->guard();

        if (! $guard->check()) {
            return null;
        }

        $user = $guard->user();

        return $user instanceof UserInterface && in_array($user->getRating(), [
            Rating::SUPER,
            Rating::MANAGER,
        ], true)
            ? $user : null;
    }

    private function registerSiteMapEntities(): void
    {
        $this->app->resolving(SpotlightContainer::class, function (SpotlightContainer $container, Application $application): void {
            if ($this->authenticatedAdministrator($application) === null) {
                return;
            }

            $siteKey = $application->make(SiteHandler::class)->getCurrentSiteKey();
            $menus = $application->make(MenuHandler::class)->menus()->fetchBySiteKey(
                $siteKey,
                'items',
            );

            if (! is_iterable($menus)) {
                return;
            }

            foreach ($menus as $menu) {
                if (
                    ! $menu instanceof Menu
                    || (string) $menu->site_key !== (string) $siteKey
                    || ! Gate::allows('access', new Instance($menu->getKey(), $siteKey))
                ) {
                    continue;
                }

                $container->add($menu, MenuImporter::KEY);
                $items = $menu->getAttribute('items');

                if (! is_iterable($items)) {
                    continue;
                }

                foreach ($items as $item) {
                    if (
                        ! $item instanceof MenuItem
                        || (string) $item->site_key !== (string) $siteKey
                        || ! Gate::allows('access', [$item, $menu])
                    ) {
                        continue;
                    }

                    $container->add($item, MenuItemImporter::KEY);

                    if (
                        ! class_exists(BoardModule::class)
                        || $item->type !== BoardModuleImporter::KEY
                    ) {
                        continue;
                    }

                    $container->add($item, BoardModuleImporter::KEY);

                    $key = $item->getKey();

                    if (! is_scalar($key) && ! $key instanceof Stringable) {
                        continue;
                    }

                    $configManager ??= $application->make(ConfigManager::class);
                    $boardConfig = $configManager->get(sprintf(
                        '%s.%s',
                        BoardModule::getId(),
                        (string) $key,
                    ));

                    if ($boardConfig?->get('comment', false)) {
                        $container->add($item, BoardCommentImporter::KEY);
                    }
                }
            }
        });
    }

    private function registerSettingsMenuEntities(): void
    {
        $this->app->resolving(SpotlightContainer::class, function (SpotlightContainer $container, Application $application): void {
            $user = $this->authenticatedAdministrator($application);

            if ($user === null) {
                return;
            }

            $isSuper = $user->getRating() === Rating::SUPER;

            foreach ($application->make(SettingsHandler::class)->getSettingsMenus($isSuper) as $menu) {
                if ($menu instanceof SettingsMenu) {
                    $this->appendSettingsMenu($container, $menu);
                }
            }
        });
    }

    private function appendSettingsMenu(SpotlightContainer $container, SettingsMenu $menu): void
    {
        if ($menu->link() !== null) {
            $container->add($menu, SettingsMenuImporter::KEY);
        }

        if (! $menu->hasChild()) {
            return;
        }

        foreach ($menu->getChildren() as $child) {
            if ($child instanceof SettingsMenu) {
                $this->appendSettingsMenu($container, $child);
            }
        }
    }
}
