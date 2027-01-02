<?php

/**
 * Class EventListener
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Menu;

use Illuminate\Contracts\Container\Container;
use Illuminate\Events\Dispatcher;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Skin\Stores\SkinInstanceStore;

/**
 * Class EventListener
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class EventListener
{
    /**
     * Container instance
     *
     * @var Container
     */
    protected $container;

    /**
     * EventListener constructor.
     *
     * @param Container $container Container instance
     */
    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * Register event listener
     *
     * @param Dispatcher $dispatcher dispatcher instance
     *
     * @return void
     */
    public function subscribe(Dispatcher $dispatcher)
    {
        $dispatcher->listen(
            'xe.menu.menuitem.created',
            function ($item) {
                $this->menuItemCreated($item);
            },
        );
        $dispatcher->listen(
            'xe.menu.menuitem.deleted',
            function ($item) {
                $this->menuItemDeleted($item);
            },
        );
    }

    /**
     * Listen to item created
     *
     * @param MenuItem $item menu item
     *
     * @return void
     *
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    protected function menuItemCreated(MenuItem $item)
    {
        $handler = $this->container->make('xe.menu');
        $menu = $handler->menus()->find($item->menu_id);
        $handler->menus()->increment($menu, $menu->getCountName());
    }

    /**
     * Listen to item deleted
     *
     * @param MenuItem $item menu item
     *
     * @return void
     *
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    protected function menuItemDeleted(MenuItem $item)
    {
        $handler = $this->container->make('xe.menu');
        $menu = $handler->menus()->find($item->menu_id);
        $handler->menus()->decrement($menu, $menu->getCountName());

        if (! $item->exists) {
            $this->container->make(SkinInstanceStore::class)->removeInstanceSelection($item->type, $item->id, $item->site_key);
        }
    }
}
