<?php

/**
 * Class EditorMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Migrations;

use App\Facades\XeSite;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Support\Migration;
use Xpressengine\User\Rating;

/**
 * Class EditorMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorMigration extends Migration
{
    public function init(): void
    {
        $this->registerEditorConfig();
        $this->registerEditorPermission();
    }

    public function installed(?string $siteKey = 'default'): void
    {
        $siteKey ??= XeSite::getCurrentSiteKey();

        if ($siteKey !== 'default') {
            $this->init();
        }
    }

    private function registerEditorConfig(): void
    {
        $configManager = app(ConfigManager::class);

        if ($configManager->get(EditorHandler::CONFIG_NAME) !== null) {
            return;
        }

        $configManager->set(EditorHandler::CONFIG_NAME, [
            'height' => 400,
            'fontSize' => '14px',
            'fontFamily' => null,
            'uploadActive' => true,
            'fileMaxSize' => 2,
            'attachMaxSize' => 10,
            'extensions' => '*',
            'tools' => [],
        ]);
    }

    private function registerEditorPermission(): void
    {
        $permissionHandler = app(PermissionHandler::class);

        if ($permissionHandler->get(EditorHandler::CONFIG_NAME) === null) {
            $permissionHandler->register(
                EditorHandler::CONFIG_NAME,
                $this->createEditorGrant(),
            );
        }
    }

    private function createEditorGrant(): Grant
    {
        $defaultRules = [
            Grant::RATING_TYPE => Rating::USER,
            Grant::GROUP_TYPE => [],
            Grant::USER_TYPE => [],
            Grant::EXCEPT_TYPE => [],
            Grant::VGROUP_TYPE => [],
        ];

        $grant = new Grant();
        $grant->set('html', $defaultRules);
        $grant->set('tool', $defaultRules);
        $grant->set('upload', $defaultRules);
        $grant->set('download', $defaultRules);

        return $grant;
    }
}
