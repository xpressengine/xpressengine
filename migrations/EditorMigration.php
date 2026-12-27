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
use Generator;
use Illuminate\Support\Facades\DB;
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

    public function checkUpdated($installedVersion = null): bool
    {
        return ! $this->missingBoardPermissions()->valid();
    }

    public function update($installedVersion = null): void
    {
        $permissions = app(PermissionHandler::class);

        foreach ($this->missingBoardPermissions() as $name => $site) {
            // 빈 권한은 해당 사이트의 상위 에디터 정책을 상속한다.
            if ($permissions->get($name, $site) === null) {
                $permissions->register($name, new Grant, $site);
            }
        }
    }

    /**
     * @return Generator<string, string>
     */
    private function missingBoardPermissions(): Generator
    {
        $editors = app(EditorHandler::class);
        $boards = DB::table('instance_route')->where('module', 'module/board@board')
            ->where('instance_id', '<>', '')->get(['site_key', 'instance_id'])->groupBy('site_key');

        foreach ($boards as $site => $routes) {
            $names = DB::table('permissions')->where('site_key', $site)
                ->where('name', 'like', EditorHandler::CONFIG_NAME.'.%')->pluck('name')->flip();

            foreach ($routes as $route) {
                $name = $editors->getPermKey($route->instance_id);

                if (! $names->has($name)) {
                    yield $name => (string) $site;
                }
            }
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

        $grant = new Grant;
        $grant->set('html', $defaultRules);
        $grant->set('tool', $defaultRules);
        $grant->set('upload', $defaultRules);
        $grant->set('download', $defaultRules);

        return $grant;
    }
}
