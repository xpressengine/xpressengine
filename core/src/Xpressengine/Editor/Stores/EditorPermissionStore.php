<?php

/**
 * Class EditorPermissionStore
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Stores;

use Xpressengine\Editor\Factories\EditorGrantFactory;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\PermissionHandler;

/**
 * Class EditorPermissionStore
 *
 * Uses the exact editor configuration namespace for permission storage.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EditorPermissionStore
{
    public function __construct(
        private PermissionHandler $permissionHandler,
        private EditorGrantFactory $editorGrantFactory,
        private EditorConfigStore $editorConfigStore,
    ) {
    }

    public function findPermission(string $instanceId): ?Permission
    {
        $permissionKey = $this->permissionKey(
            $instanceId,
        );

        if ($permissionKey === null) {
            return null;
        }

        return $this->permissionHandler->get(
            $permissionKey,
        );
    }

    public function registerDefaultPermission(string $instanceId): void
    {
        $permissionKey = $this->permissionKey(
            $instanceId,
        );

        if ($permissionKey === null) {
            return;
        }

        $this->permissionHandler->register(
            $permissionKey,
            $this->editorGrantFactory->makeDefault(),
        );
    }

    private function permissionKey(string $instanceId): ?string
    {
        $normalizedInstanceId = trim($instanceId);

        if ($normalizedInstanceId === '') {
            return null;
        }

        return $this->editorConfigStore->resolveConfigKey(
            $normalizedInstanceId,
        );
    }
}
