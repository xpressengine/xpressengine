<?php

/**
 * Class PluginInstall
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

/**
 * 마켓 플러그인 설치 명령을 처리한다.
 *
 * - 명령 입력을 플러그인 패키지 정보로 해석한다.
 * - 설치 전 사용자 확인과 Composer update 실행을 조율한다.
 * - 설치 결과를 출력하고 옵션에 따라 설치된 플러그인을 활성화한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('plugin:install
    {plugin* : The plugin for install. if you want specify version then use "plugin:version"}
    {--activate : Activate the plugin after install}')]
#[Description('Install new plugin of XpressEngine')]
final class PluginInstall extends PluginOperationCommand
{


    /**
     * 지정한 마켓 플러그인을 설치한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    public function handle(): int
    {
        $this->runDoctorPreflight(
            checkDatabase: true,
            failureMessage: 'Plugin install preflight failed. Resolve doctor errors and retry.',
            checkPluginRepository: true,
            checkDiskSpace: true,
        );

        $pluginPackages = $this->resolveInstallPluginPackages();

        $this->displayInstallPluginPackages(
            $pluginPackages,
        );

        if ($this->confirmPluginDownload() === false) {
            return self::SUCCESS;
        }

        $this->startPlugin(
            callback: function () use ($pluginPackages) {
                $this->installPluginPackages($pluginPackages);
            },
            onError: function () {
                $this->printFailedPlugins();
            },
        );

        $this->displayPluginInstallResult(
            $pluginPackages,
        );

        return self::SUCCESS;
    }

    /**
     * 명령 입력을 설치할 플러그인 패키지 정보 목록으로 변환한다.
     *
     * @throws Exception
     */
    private function resolveInstallPluginPackages(): array
    {
        $pluginPackages = [];

        foreach ($this->resolvePluginInputs() as $pluginInput) {
            [$pluginId, $version] = $this->parse($pluginInput);

            $this->guardPluginIsNotInstalled($pluginId);

            $pluginPackages[] = $this->resolvePluginPackageInfo(
                $pluginId,
                $version,
            );
        }

        return $pluginPackages;
    }

    /**
     * 설치할 플러그인 입력 목록을 명령 인자에서 읽는다.
     */
    private function resolvePluginInputs(): array
    {
        return (array) $this->argument('plugin');
    }

    /**
     * 이미 설치된 플러그인을 다시 설치하지 못하게 한다.
     *
     * @throws Exception
     */
    private function guardPluginIsNotInstalled(string $pluginId): void
    {
        if ($this->pluginHandler->getPlugin($pluginId) === null) {
            return;
        }

        throw new Exception(
            'The plugin is already installed.',
        );
    }

    /**
     * 설치 예정 플러그인 정보를 사용자에게 출력한다.
     */
    private function displayInstallPluginPackages(array $pluginPackages): void
    {
        $this->components->warn(
            PHP_EOL.'Information of the plugin that should be installed:',
        );

        // 사용자가 다운로드 전에 설치될 패키지명과 버전을 검토할 수 있도록 표시한다.
        $this->table(
            [
                'Title',
                'Package',
                'Version',
            ],
            array_map(
                fn (array $pluginPackage): array => [
                    $pluginPackage['title'],
                    $pluginPackage['name'],
                    $pluginPackage['version'],
                ],
                $pluginPackages,
            ),
        );
    }

    /**
     * 대화형 콘솔에서는 실제 다운로드 전에 사용자 확인을 받는다.
     */
    private function confirmPluginDownload(): bool
    {
        if (! $this->input->isInteractive()) {
            return true;
        }

        return $this->confirm(
            "Above plugin will be downloaded. \r\n ".
            "Dependent plugins can be downloaded together. \r\n ".
            'It may take up to a few minutes. Do you want to download the plugin?',
        );
    }

    /**
     * composer.plugins.json에 설치 작업을 기록하고 Composer update를 실행한다.
     *
     * @throws Throwable
     */
    private function installPluginPackages(array $pluginPackages): void
    {
        // Composer update 전에 설치 대상 패키지를 operator의 install 요구사항으로 기록한다.
        $this->writeRequire(
            'install',
            $pluginPackages,
        );

        $packageNames = Arr::pluck($pluginPackages, 'name');

        $this->components->task(
            'Run composer update --with-dependencies '.implode(' ', $packageNames),
            fn () => $this->composerUpdate($packageNames),
        );
    }

    /**
     * 설치 결과를 출력하고 요청된 경우 설치 플러그인을 활성화한다.
     *
     * @throws Throwable
     */
    private function displayPluginInstallResult(array $pluginPackages): void
    {
        $changedPlugins = $this->resolvedChangedPlugins();

        $this->printChangedPlugins($changedPlugins);

        $installedPlugins = Arr::get(
            $changedPlugins,
            'installed',
            [],
        );

        if (count($installedPlugins) < 1) {
            $this->components->error(
                'Installation failed. Because of the dependencies between plugins, '.
                "Installation may not be able to success. Please check the plugin's dependencies.",
            );

            return;
        }

        $this->activateInstalledPlugins(
            Arr::pluck($pluginPackages, 'id'),
        );

        foreach ($installedPlugins as $pluginName => $version) {
            $this->components->info(
                "{$pluginName}:{$version} plugin is installed",
            );
        }
    }

    /**
     * activate 옵션이 지정된 경우 설치된 플러그인을 활성화한다.
     *
     * @throws Throwable
     */
    private function activateInstalledPlugins(array $pluginIds): void
    {
        if (! $this->option('activate')) {
            return;
        }

        foreach ($pluginIds as $pluginId) {
            $this->activatePlugin($pluginId);
        }
    }
}
