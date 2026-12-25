<?php

/**
 * Class PluginDeactivate
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin;

use Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Throwable;
use Xpressengine\Plugin\PluginEntity;

/**
 * Class PluginDeactivate
 *
 * 플러그인 비활성화 명령을 처리한다.
 *
 * - 명령 인자로 전달된 플러그인 ID 목록을 조회한다.
 * - 존재하지 않는 플러그인은 명확한 예외로 중단한다.
 * - 활성 플러그인만 비활성화하고 이미 비활성화된 플러그인은 상태 메시지만 출력한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:deactivate
    {plugin* : The plugin to deactivate.}')]
#[Description('Deactivate a plugin of XpressEngine')]
final class PluginDeactivate extends PluginOperationCommand
{
    /**
     * 지정한 플러그인 목록을 비활성화한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    public function handle(): int
    {
        $deactivationPlugins = $this->resolveDeactivationPlugins();

        foreach ($deactivationPlugins as $pluginId => $plugin) {
            $this->deactivateResolvedPlugin(
                $pluginId,
                $plugin,
            );
        }

        return self::SUCCESS;
    }

    /**
     * 명령 인자로 전달된 플러그인 ID 목록을 조회한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    private function resolveDeactivationPlugins(): array
    {
        $pluginIds = $this->resolvePluginIdsInput();

        $pluginCollection = $this->pluginHandler->getAllPlugins(
            refresh: true,
        );

        return $pluginCollection->getList(
            $pluginIds,
        );
    }

    /**
     * 비활성화할 플러그인 ID 목록을 명령 인자에서 읽는다.
     */
    private function resolvePluginIdsInput(): array
    {
        return (array) $this->argument('plugin');
    }

    /**
     * 플러그인이 활성 상태일 때만 비활성화한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    private function deactivateResolvedPlugin(string $pluginId, ?PluginEntity $plugin): void
    {
        if ($plugin === null) {
            throw new Exception(
                "Plugin not found: {$pluginId}",
            );
        }

        if (! $plugin->isActivated()) {
            $this->components->warn(
                "{$pluginId} is already deactivated",
            );

            return;
        }

        $this->components->task(
            "Deactivating {$pluginId}",
            fn () => $this->pluginHandler->deactivatePlugin(
                $plugin->getId(),
            ),
        );
    }
}
