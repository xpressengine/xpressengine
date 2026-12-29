<?php

/**
 * Class WidgetBoxPolicy
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Models\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Support\Facades\Gate;
use Xpressengine\Site\SiteHandler;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Stores\WidgetBoxPermissionStore;

/**
 * Class WidgetBoxPolicy
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Models\Policies
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxPolicy
{
    use HandlesAuthorization;

    public const string EDIT = 'edit';

    public const string UPDATE = 'update';

    public const string MANAGE_PERMISSIONS = 'managePermissions';

    public function __construct(
        private readonly WidgetBoxPermissionStore $permissionStore,
    ) {
    }

    public function update(UserInterface $user, WidgetBox $widgetBox): bool
    {
        return $this->allowsEditPermission($user, $widgetBox);
    }

    public function managePermissions(UserInterface $user, WidgetBox $widgetBox): bool
    {
        return $user->isAdmin() && $this->allowsEditPermission($user, $widgetBox);
    }

    public function edit(UserInterface $user, WidgetBox $widgetBox): bool
    {
        return $this->allowsEditPermission($user, $widgetBox);
    }

    private function allowsPermission(string $ability, WidgetBox $widgetBox, UserInterface $user): bool
    {
        $siteKey = $widgetBox->getSiteKey();
        $current = trim((string) app(SiteHandler::class)->getCurrentSiteKey());

        if (
            $siteKey === null
            || $current === ''
            || $siteKey !== $current
        ) {
            return false;
        }

        $id = $widgetBox->getKey();

        if (! is_string($id) && ! is_int($id)) {
            return false;
        }

        $permission = $this->permissionStore->findPermission((string) $id, $siteKey);

        return $permission !== null && Gate::forUser($user)->allows($ability, $permission);
    }

    private function allowsEditPermission(UserInterface $user, WidgetBox $widgetBox): bool
    {
        return $this->allowsPermission(ability: self::EDIT, widgetBox: $widgetBox, user: $user);
    }
}
