<?php

/**
 * Class PluginUninstall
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
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use RuntimeException;
use Throwable;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\Dependencies\PluginDependencyGraph;
use Xpressengine\Plugin\Dependencies\PluginDependencyGuard;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Class PluginUninstall
 *
 * 설치된 플러그인을 제거하는 명령을 처리한다.
 *
 * - 명령 입력을 제거할 플러그인 정보로 해석한다.
 * - 활성 플러그인은 force 옵션에 따라 비활성화 후 제거한다.
 * - Composer 관리 플러그인과 개발 모드 플러그인의 제거 흐름을 분리해 실행한다.
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginUninstall extends PluginOperationCommand
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'plugin:uninstall
                        {plugin* : The plugin for uninstall}
                        {--f|force : deactivate the plugin if plugin is activated.}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Uninstall plugin of XpressEngine';

    /**
     * 플러그인 제거 명령에 필요한 협력자를 주입한다.
     */
    public function __construct(
        Operator $operator,
        PluginHandler $pluginHandler,
        PluginProvider $pluginProvider,
        /**
         * 개발 모드 플러그인 디렉터리 삭제에 사용하는 파일시스템 협력자.
         */
        private Filesystem $filesystem,
    ) {
        parent::__construct(
            $operator,
            $pluginHandler,
            $pluginProvider,
        );
    }

    /**
     * 지정한 플러그인을 제거한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    public function handle(): int
    {
        $pluginPackages = $this->resolveUninstallPluginPackages();

        // Check the whole request before --force can deactivate even the first plugin.
        $guard = new PluginDependencyGuard(
            new PluginDependencyGraph($this->pluginHandler->getPlugins()),
        );

        foreach ($pluginPackages as $package) {
            $guard->assertCanUninstall($package['id']);
        }

        $this->displayUninstallPluginPackages($pluginPackages);
        $this->warnPluginUninstallRisk();

        if ($this->confirmPluginUninstall() === false) {
            return self::SUCCESS;
        }

        $this->startPlugin(
            callback: function () use ($pluginPackages): void {
                $composerUpdateRan = $this->uninstallPluginPackages($pluginPackages);

                $remainingPackageNames = $composerUpdateRan
                    ? $this->displayComposerManagedPluginUninstallResult(
                        $this->filterComposerManagedPluginPackages($pluginPackages),
                    )
                    : [];

                $remainingPackageNames = array_merge(
                    $remainingPackageNames,
                    $this->deleteDevelopPluginDirectories(
                        $this->filterDevelopPluginPackages($pluginPackages),
                    ),
                );

                if ($remainingPackageNames !== []) {
                    throw new RuntimeException(
                        'Uninstall failed. Could not remove '.implode(
                            ', ',
                            $remainingPackageNames,
                        ).'. '.
                        'Check plugin dependencies and directory permissions.',
                    );
                }
            },
            onError: function (): void {
                $this->printFailedPlugins();
            },
        );

        return self::SUCCESS;
    }

    /**
     * 명령 입력을 제거할 플러그인 패키지 정보 목록으로 변환한다.
     *
     * @throws Exception
     */
    private function resolveUninstallPluginPackages(): array
    {
        $pluginPackages = [];

        foreach ($this->resolvePluginInputs() as $pluginInput) {
            [$pluginId] = $this->parse($pluginInput);
            $pluginEntity = $this->resolveInstalledPlugin($pluginId);

            $pluginPackages[] = [
                'id' => $pluginId,
                'name' => $pluginEntity->getName(),
                'version' => $pluginEntity->getVersion(),
                'title' => $pluginEntity->getTitle(),
                'plugin' => $pluginEntity,
            ];
        }

        return $pluginPackages;
    }

    /**
     * 제거할 플러그인 입력 목록을 명령 인자에서 읽는다.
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

        throw new Exception(
            'Plugin not found',
        );
    }

    /**
     * 제거 예정 플러그인 정보를 사용자에게 출력한다.
     */
    private function displayUninstallPluginPackages(array $pluginPackages): void
    {
        $this->components->warn(
            PHP_EOL.'Information of the plugin that should be uninstalled:',
        );

        // 제거 대상의 표시명, 패키지명, 설치 버전을 열로 분리해 검토하기 쉽게 표시한다.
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
     * 플러그인 제거가 사이트 동작에 영향을 줄 수 있음을 알린다.
     */
    private function warnPluginUninstallRisk(): void
    {
        $this->components->warn(
            'Above plugin will be uninstalled. After the plugin is deleted, the site may not work well.',
        );
    }

    /**
     * 대화형 콘솔에서는 실제 제거 전에 사용자 확인을 받는다.
     */
    private function confirmPluginUninstall(): bool
    {
        // 비대화형 실행에서는 확인 질문을 띄울 수 없으므로 제거 흐름을 계속 진행한다.
        if (! $this->input->isInteractive()) {
            return true;
        }

        return $this->confirm(
            "Above plugin will be uninstalled.  \r\n ".
            "After the plugin is uninstalled, the site may not work well. \r\n ".
            "It may take up to a few minutes. \r\n ".
            'Do you want to remove the plugin?',
        );
    }

    /**
     * XE uninstall hook을 실행하고 Composer 관리 플러그인은 패키지 제거까지 진행한다.
     *
     * @throws Exception
     * @throws Throwable
     */
    private function uninstallPluginPackages(array $pluginPackages): bool
    {
        $this->guardActivatedPluginsCanBeUninstalled(
            $pluginPackages,
        );

        $this->uninstallPlugins($pluginPackages);

        // Composer로 설치된 플러그인만 패키지 제거 대상에 포함하고 개발 모드 플러그인은 별도 처리합니다.
        $composerManagedPluginPackages = $this->filterComposerManagedPluginPackages(
            $pluginPackages,
        );

        if (blank($composerManagedPluginPackages)) {
            return false;
        }

        $this->uninstallComposerManagedPluginPackages(
            $composerManagedPluginPackages,
        );

        return true;
    }

    /**
     * 활성 플러그인은 force 옵션이 있을 때만 비활성화 후 제거할 수 있다.
     *
     * @throws Exception
     * @throws Throwable
     */
    private function guardActivatedPluginsCanBeUninstalled(array $pluginPackages): void
    {
        foreach ($pluginPackages as $pluginPackage) {
            if (! $pluginPackage['plugin']->isActivated()) {
                continue;
            }

            if (! $this->option('force')) {
                throw new Exception(
                    'It is not possible to uninstall the active plug-ins. '.
                    'If you want to deactivate plugin before uninstall, please use the -f or --force option.',
                );
            }

            $this->deactivatePlugin(
                $pluginPackage['id'],
            );
        }
    }

    /**
     * 플러그인 파일 제거 전 XE uninstall hook을 실행한다.
     *
     * @throws Throwable
     */
    private function uninstallPlugins(array $pluginPackages): void
    {
        foreach ($pluginPackages as $pluginPackage) {
            $this->pluginHandler->uninstallPlugin($pluginPackage['id']);
        }
    }

    /**
     * Composer가 vendor 아래에서 관리하는 플러그인만 추린다.
     */
    private function filterComposerManagedPluginPackages(array $pluginPackages): array
    {
        return array_values(
            array_filter(
                $pluginPackages,
                function (array $pluginPackage): bool {
                    return ! $pluginPackage['plugin']->hasVendor();
                },
            ),
        );
    }

    /**
     * 개발 모드 플러그인처럼 플러그인 자체 vendor를 가진 항목만 추린다.
     */
    private function filterDevelopPluginPackages(array $pluginPackages): array
    {
        return array_values(
            array_filter(
                $pluginPackages,
                function (array $pluginPackage): bool {
                    return $pluginPackage['plugin']->hasVendor();
                },
            ),
        );
    }

    /**
     * composer.plugins.json에 제거 작업을 기록하고 Composer update를 실행한다.
     *
     * @throws Throwable
     */
    private function uninstallComposerManagedPluginPackages(array $pluginPackages): void
    {
        $this->updateComposerPackages('uninstall', $pluginPackages);
    }

    /**
     * Composer로 제거된 플러그인 결과를 사용자에게 출력한다.
     */
    private function displayComposerManagedPluginUninstallResult(array $packages): array
    {
        $changedPlugins = $this->resolvedChangedPlugins();

        $this->printChangedPlugins(
            $changedPlugins,
        );

        $uninstalledPlugins = Arr::get($changedPlugins, 'uninstalled', []);

        // Composer 실행은 끝났지만 제거 결과가 없으면 의존성 때문에 삭제가 막힌 것으로 안내한다.
        if (count($uninstalledPlugins) < 1) {
            $this->components->error(
                'Uninstall failed. Because of the dependencies between plugins, '.
                "Uninstall may not be able to success. Please check the plugin's dependencies.",
            );

            return array_column($packages, 'name');
        }

        foreach ($uninstalledPlugins as $pluginName => $version) {
            $this->components->info(
                "{$pluginName}:{$version} plugin is uninstalled",
            );
        }

        return array_values(array_diff(
            array_column($packages, 'name'),
            array_keys($uninstalledPlugins),
        ));
    }

    /**
     * 개발 모드 플러그인의 실제 디렉터리를 제거한다.
     */
    private function deleteDevelopPluginDirectories(array $pluginPackages): array
    {
        $remainingPackageNames = [];

        foreach ($pluginPackages as $pluginPackage) {
            $this->checkTimeLimit();
            $pluginDirectoryDeleted = $this->filesystem->deleteDirectory(
                plugins_path($pluginPackage['id']),
            );

            if ($pluginDirectoryDeleted && ! $this->filesystem->isDirectory(plugins_path($pluginPackage['id']))) {
                $this->components->info(
                    $pluginPackage['name'].':'.$pluginPackage['version'].' plugin is uninstalled',
                );

                continue;
            }

            $remainingPackageNames[] = $pluginPackage['name'];
            $this->components->warn(
                'Unable to remove ['.$pluginPackage['name'].
                '] plugin. Please delete the directory of plugin manually.',
            );
        }

        return $remainingPackageNames;
    }
}
