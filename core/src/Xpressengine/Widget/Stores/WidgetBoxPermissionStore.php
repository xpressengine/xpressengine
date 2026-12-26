<?php

/**
 * Class WidgetBoxPermissionStore
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Stores;

use Xpressengine\Permission\Permission;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Widget\Factories\WidgetBoxGrantFactory;

/**
 * Class WidgetBoxPermissionStore
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WidgetBoxPermissionStore
{
    private const string PERMISSION_NAME_PREFIX = 'widgetbox';

    public function __construct(
        private PermissionHandler $permissionHandler,
        private WidgetBoxGrantFactory $grantFactory,
    ) {
    }

    public function findPermission(string $widgetBoxId, ?string $siteKey = null): ?Permission
    {
        $name = $this->permissionName($widgetBoxId);
        $siteKey = $this->resolveSiteKey($siteKey);

        return $name === null || $siteKey === null ? null : $this->permissionHandler->get(
            $name,
            $siteKey,
        );
    }

    public function registerDefaultEditPermission(string $widgetBoxId, ?string $siteKey = null): void
    {
        $name = $this->permissionName($widgetBoxId);
        $siteKey = $this->resolveSiteKey($siteKey);

        if (
            $name === null
            || $siteKey === null
            || $this->permissionHandler->get($name, $siteKey) !== null
        ) {
            return;
        }

        $this->permissionHandler->register($name, $this->grantFactory->makeDefault(), $siteKey);
    }

    public function destroyEditPermission(string $widgetBoxId, ?string $siteKey = null): void
    {
        $name = $this->permissionName($widgetBoxId);
        $siteKey = $this->resolveSiteKey($siteKey);

        if ($name !== null && $siteKey !== null) {
            $this->permissionHandler->destroy($name, $siteKey);
        }
    }

    private function permissionName(string $widgetBoxId): ?string
    {
        $normalizedWidgetBoxId = $this->normalizeWidgetBoxId($widgetBoxId);

        return $normalizedWidgetBoxId !== ''
            ? self::PERMISSION_NAME_PREFIX.'.'.$normalizedWidgetBoxId
            : null;
    }

    private function normalizeWidgetBoxId(string $widgetBoxId): string
    {
        $normalizedWidgetBoxId = trim($widgetBoxId);
        $normalizedWidgetBoxId = ltrim($normalizedWidgetBoxId, '\\/.');
        $normalizedWidgetBoxId = trim($normalizedWidgetBoxId, '.');
        $normalizedWidgetBoxId = preg_replace('/[.\/\\\\]+/', '.', $normalizedWidgetBoxId) ?? '';

        return trim($normalizedWidgetBoxId, '.');
    }

    private function resolveSiteKey(?string $siteKey): ?string
    {
        $siteKey = trim($siteKey ?? (string) app(SiteHandler::class)->getCurrentSiteKey());

        return $siteKey === '' ? null : $siteKey;
    }
}
