<?php

/**
 * Class MenuItemPolicy
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Menu;

use Illuminate\Support\Facades\Gate;
use Xpressengine\Menu\Models\Menu;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\User\UserInterface;

/**
 * Class MenuItemPolicy
 *
 * @category    Menu
 * @package     Xpressengine\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuItemPolicy
{
    public function __construct(
        private readonly PermissionHandler $permissionHandler,
    ) {
    }

    public function access(UserInterface $user, MenuItem $item, ?Menu $menu = null): bool
    {
        return $this->allows($user, $item, 'access', $menu);
    }

    public function visible(UserInterface $user, MenuItem $item, ?Menu $menu = null): bool
    {
        if ((int) $item->activated !== 1) {
            return false;
        }

        return $this->allows($user, $item, 'visible', $menu);
    }

    private function allows(UserInterface $user, MenuItem $item, string $action, ?Menu $menu = null): bool
    {
        if ($menu !== null && $item->menu_id === $menu->getKey()) {
            $item->setRelation('menu', $menu);
        }

        $menuId = $item->menu_id ?? $item->menu?->getKey();
        $permission = $this->permissionHandler->get(
            $menuId.'.'.implode('.', $item->getBreadcrumbs()->map->getKey()->all()),
            $item->site_key ?? null,
        );

        // Missing grants must not make a private menu public.
        return $permission instanceof Permission && Gate::forUser($user)->allows(
            $action,
            $permission,
        );
    }
}
