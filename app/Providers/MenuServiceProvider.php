<?php

/**
 * Class MenuServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use App\UIObjects\Menu\MenuSelect;
use App\UIObjects\Menu\MenuType;
use App\UIObjects\Menu\TypeSelect;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Menu\EventListener;
use Xpressengine\Menu\MenuHandler;
use Xpressengine\Menu\MenuItemPolicy;
use Xpressengine\Menu\MenuType\DirectLink;
use Xpressengine\Menu\Models\Menu;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Menu\ModuleHandler;
use Xpressengine\Menu\Repositories\IdentifierGenerator;
use Xpressengine\Menu\Repositories\MenuItemRepository;
use Xpressengine\Menu\Repositories\MenuRepository;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Routing\RouteRepository;

/**
 * Class MenuServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        MenuItem::class => MenuItemPolicy::class,
    ];

    /**
     * Service Provider Boot
     *
     * @return void
     */
    public function boot(GateContract $gate)
    {
        MenuItemRepository::setMenuModelProvider(function () {
            return MenuRepository::getModel();
        });
        MenuRepository::setModel(Menu::class);
        MenuItemRepository::setModel(MenuItem::class);

        $this->app->make('events')->subscribe(EventListener::class);

        $pluginRegister = $this->app->make(PluginRegister::class);

        $pluginRegister->add(MenuType::class);
        $pluginRegister->add(MenuSelect::class);
        $pluginRegister->add(TypeSelect::class);
        $pluginRegister->add(DirectLink::class);

        foreach ($this->policies as $class => $policy) {
            $gate->policy($class, $policy);
        }

        // 메뉴아이템의 링크를 편하게 제공하기 위한 resolver 등록
        MenuItem::setLinkResolver(function (MenuItem $item) {
            $title = $item->title;

            $basicImageId = $item->basic_image_id;
            $basicImage = $basicImageId !== null ? $item->getRelationValue('basicImage') : null;

            if ($basicImage === null) {
                return $title;
            }

            $image = $item->isSelected() ? $item->getSelectedImage() : $basicImage;
            $hoverImage = $item->getHoverImage();

            app(FrontendHandler::class)->preload()
                ->href($hoverImage)
                ->as('image')
                ->load();

            return new HtmlString(sprintf(
                '<img src="%s" class="__xe_menu_image" data-hover="%s" alt="%s"/>',
                e((string) $image),
                e((string) $hoverImage),
                e($title),
            ));
        });
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(
            MenuHandler::class,
            function ($app) {
                $generator = new IdentifierGenerator($app[Keygen::class]);

                $proxyHandler = $app[InterceptionHandler::class]->proxy(MenuHandler::class);

                return new $proxyHandler(
                    new MenuRepository($generator),
                    new MenuItemRepository($generator, $app['events']),
                    $app[ConfigManager::class],
                    new ModuleHandler($app[PluginRegister::class]),
                    $app[RouteRepository::class],
                );
            }
        );
        $this->app->alias(MenuHandler::class, 'xe.menu');
    }
}
