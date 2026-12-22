<?php

/**
 * Class PluginUpdate
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin;

use Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Support\Arr;
use Throwable;
use Xpressengine\Plugin\PluginEntity;

/**
 * 마켓 플러그인 갱신 명령을 처리한다.
 *
 * - 명령 입력을 갱신할 플러그인 패키지 정보로 해석한다.
 * - 개발 모드 플러그인은 갱신 대상에서 제외한다.
 * - Composer update 실행과 갱신 결과 출력을 조율한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:update
    {plugin* : The plugin for install. if you want specify version then use "plugin:version"}')]
#[Description('Update a plugin of XpressEngine')]
final class PluginUpdate extends PluginOperationCommand
{


    /**
     * 지정한 마켓 플러그인을 갱신한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    public function handle(): int
    {
        $this->runDoctorPreflight(
            checkDatabase: true,
            failureMessage: 'Plugin update preflight failed. Resolve doctor errors and retry.',
            checkPluginRepository: true,
            checkDiskSpace: true,
        );

        $pluginPackages = $this->resolveUpdatePluginPackages();

        $this->displayUpdatePluginPackages(
            $pluginPackages,
        );

        if ($this->confirmPluginDownload() === false) {
            return self::SUCCESS;
        }

        $this->startPlugin(
            callback: function () use ($pluginPackages) {
                $this->updatePluginPackages($pluginPackages);
            },
            onError: function () {
                $this->printFailedPlugins();
            },
        );

        $this->displayPluginUpdateResult();

        return self::SUCCESS;
    }

    /**
     * 명령 입력을 갱신할 플러그인 패키지 정보 목록으로 변환한다.
     *
     * @throws Exception
     */
    private function resolveUpdatePluginPackages(): array
    {
        $pluginPackages = [];

        foreach ($this->resolvePluginInputs() as $pluginInput) {
            [$pluginId, $version] = $this->parse($pluginInput);

            $pluginEntity = $this->resolveInstalledPlugin($pluginId);

            $this->guardPluginIsNotDevelopMode(
                $pluginEntity,
            );

            // 갱신 대상 출력에서 현재 설치 버전을 함께 보여주기 위해 패키지 정보에 플러그인 엔티티를 보관한다.
            $pluginPackages[] = array_merge(
                $this->resolvePluginPackageInfo(
                    $pluginId,
                    $version,
                ),
                ['plugin' => $pluginEntity],
            );
        }

        return $pluginPackages;
    }

    /**
     * 갱신할 플러그인 입력 목록을 명령 인자에서 읽는다.
     */
    private function resolvePluginInputs(): array
    {
        return (array) $this->argument('plugin');
    }

    /**
     * 설치된 플러그인을 조회한다.
     *
     * @throws Exception
     */
    private function resolveInstalledPlugin(string $pluginId): PluginEntity
    {
        $pluginEntity = $this->pluginHandler->getPlugin($pluginId);

        if ($pluginEntity instanceof PluginEntity) {
            return $pluginEntity;
        }

        throw new Exception('Plugin not found');
    }

    /**
     * vendor 디렉터리가 있는 개발 모드 플러그인은 Composer 갱신 대상에서 제외한다.
     *
     * @throws Exception
     */
    private function guardPluginIsNotDevelopMode(PluginEntity $pluginEntity): void
    {
        if (! file_exists($pluginEntity->getPath('vendor'))) {
            return;
        }

        throw new Exception(
            "The plugin is in develop mode. Can't update plugin in develop mode.",
        );
    }

    /**
     * 갱신 예정 플러그인 정보를 사용자에게 출력한다.
     */
    private function displayUpdatePluginPackages(array $pluginPackages): void
    {
        $this->components->warn(
            PHP_EOL.'Information of the plugin that should be updated:',
        );

        // 갱신 전후 버전을 분리해 사용자가 변경 범위를 확인할 수 있게 표시한다.
        $this->table(
            [
                'Title',
                'Package',
                'Current',
                'Target',
            ],
            array_map(
                fn (array $pluginPackage): array => [
                    $pluginPackage['title'],
                    $pluginPackage['name'],
                    $pluginPackage['plugin']->getVersion(),
                    $pluginPackage['version'],
                ],
                $pluginPackages,
            ),
        );
    }

    /**
     * 대화형 콘솔에서는 새 버전 다운로드 전에 사용자 확인을 받는다.
     */
    private function confirmPluginDownload(): bool
    {
        if (! $this->input->isInteractive()) {
            return true;
        }

        return $this->confirm(
            "The new version of above plugin will be downloaded. \r\n ".
            "Dependent plugins can be installed together. \r\n ".
            'It may take up to a few minutes. Do you want to download the plugin?',
        );
    }

    /**
     * composer.plugins.json에 갱신 작업을 기록하고 Composer update를 실행한다.
     *
     * @throws Throwable
     */
    private function updatePluginPackages(array $pluginPackages): void
    {
        $this->writeRequire(
            'update',
            $pluginPackages,
        );

        $packageNames = Arr::pluck(
            $pluginPackages,
            'name',
        );

        $this->components->task(
            'Run composer update --with-dependencies '.implode(' ', $packageNames),
            fn () => $this->composerUpdate($packageNames),
        );
    }

    /**
     * 갱신 결과를 사용자에게 출력한다.
     */
    private function displayPluginUpdateResult(): void
    {
        $changedPlugins = $this->resolvedChangedPlugins();

        $this->printChangedPlugins(
            $changedPlugins,
        );

        $updatedPlugins = Arr::get($changedPlugins, 'updated', []);

        if (count($updatedPlugins) < 1) {
            $this->components->error(
                'Plugin update failed. It may have failed due to dependencies between plugins. '.
                'Please check the plugin dependencies.',
            );

            return;
        }

        foreach ($updatedPlugins as $pluginName => $version) {
            $this->components->info(
                "{$pluginName}:{$version} plugin is updated",
            );
        }
    }
}
