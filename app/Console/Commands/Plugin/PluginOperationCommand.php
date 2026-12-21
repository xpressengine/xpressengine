<?php

/**
 * Class PluginOperationCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Plugin;

use App\Console\Commands\Operation\ShouldOperationCommand;
use App\Console\Commands\Plugin\Concerns\WritesPluginRequirements;
use Exception;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;
use Xpressengine\Foundation\Operations\PluginOperation;
use Xpressengine\Foundation\Operator;
use Xpressengine\Installer\XpressengineInstaller;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;

/**
 * Abstract Class PluginOperationCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class PluginOperationCommand extends ShouldOperationCommand
{
    use WritesPluginRequirements;

    protected const ?string OPERATION_TYPE = Operator::TYPE_PLUGIN;

    protected bool $composerSucceeded = false;

    public function __construct(
        Operator $operator,
        protected PluginHandler $pluginHandler,
        protected PluginProvider $pluginProvider,
    ) {
        parent::__construct($operator);
    }

    /**
     * Refresh the plugin list inside the operation's error handling boundary.
     *
     * @throws Throwable
     */
    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        parent::initialize($input, $output);

        $this->composerSucceeded = false;
        $this->pluginHandler->getAllPlugins(true);
    }

    /**
     * Write require to composer.plugins.json
     *
     * @param string $action keyword for action (install, update, uninstall)
     * @param array $data data for plugins
     * @return void
     */
    protected function writeRequire(string $action, array $data): void
    {
        $this->checkTimeLimit();
        $operation = $this->pluginOperation();

        foreach ($data as $packageRequirement) {
            if ($action === 'uninstall') {
                $operation->uninstall($packageRequirement['name']);
            } else {
                $operation->{$action}($packageRequirement['name'], $packageRequirement['version']);
            }
        }

        $this->operator->save();
    }

    protected function resolvePrivatePluginNameInput(): string
    {
        $name = (string) $this->argument('name');

        if (! preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9_.-]*$/D', $name)) {
            throw new InvalidArgumentException("Invalid plugin name [{$name}].");
        }

        return $name;
    }

    protected function installPrivatePluginPackage(string $name): void
    {
        $this->updateComposerPackages('install', [
            ['name' => 'xpressengine-plugin/'.$name, 'version' => '*'],
        ]);
    }

    /**
     * Apply the requested plugin changes in one Composer update.
     * @throws Throwable
     */
    protected function updateComposerPackages(string $action, array $data): void
    {
        $this->writeRequire($action, $data);
        $this->composerUpdate(array_column($data, 'name'));
    }

    /**
     * Execute composer update.
     *
     * @param array $packages specific package name. no need version
     * @return void
     * @throws Throwable
     */
    protected function composerUpdate(array $packages): void
    {
        // 현재 작업을 확인하기 전에는 이전 명령의 설정을 롤백하지 않는다.
        $operation = $this->pluginOperation();

        try {
            $this->whileOperationIsOwned(fn () => $this->applyRequire($operation));
            $this->prepareComposer();
            $this->checkTimeLimit();

            $options = ['--with-dependencies' => true];

            if (app()->environment('production')) {
                $options['--no-dev'] = true;
            }

            $this->components->task(
                'Run composer update '.implode(' ', array_keys($options)).' '.implode(' ', $packages),
                function () use ($options, $packages) {
                    $composerExitCode = $this->runComposer([
                        'command' => 'update',
                        ...$options,
                        '--working-dir' => base_path(),
                        'packages' => $packages,
                    ], skipPlugin: false, output: $this->output);

                    if ($composerExitCode !== 0) {
                        throw new RuntimeException('Composer update failed..', $composerExitCode);
                    }
                },
            );
        } catch (Throwable $e) {
            $this->whileOperationIsOwned(fn () => $this->rollbackRequire());

            throw $e;
        }

        // 결과 저장이나 종료 시점에 실패해도 Composer가 설치한 원본은 유지한다.
        $this->composerSucceeded = true;

        if ($this->operator->getOperation() !== $operation) {
            throw new RuntimeException('The plugin operation changed during the Composer update.');
        }

        $operation->setResult(XpressengineInstaller::$changed, XpressengineInstaller::$failed);
        $this->operator->save();
    }

    /**
     * Run composer dump command.
     *
     * @param string $path working directory
     * @return int
     * @throws Exception
     */
    protected function composerDump(string $path): int
    {
        $composerInputs = [
            'command' => 'dump-autoload',
            '--working-dir' => $path,
        ];

        return $this->runComposer($composerInputs, skipPlugin: false, output: $this->output);
    }

    /**
     * Activate plugin.
     *
     * @param string $pluginId plugin id
     * @return void
     *
     * @throws Throwable
     */
    protected function activatePlugin(string $pluginId): void
    {
        $this->pluginHandler->getAllPlugins(refresh: true);

        if ($this->pluginHandler->isActivated($pluginId) === false) {
            $this->pluginHandler->activatePlugin($pluginId);
        }
    }

    /**
     * Deactivate plugin.
     *
     * @param string $pluginId plugin id
     * @return void
     *
     * @throws Throwable
     */
    protected function deactivatePlugin(string $pluginId): void
    {
        $this->pluginHandler->getAllPlugins(true);

        if ($this->pluginHandler->isActivated($pluginId)) {
            $this->pluginHandler->deactivatePlugin($pluginId);
        }
    }

    /**
     * Get changed.
     *
     * @return array
     */
    protected function resolvedChangedPlugins(): array
    {
        $defaults = [
            'installed' => [],
            'updated' => [],
            'uninstalled' => [],
        ];

        return array_merge($defaults, $this->pluginOperation()->getChanged());
    }

    /**
     * Get failed.
     *
     * @return array
     */
    protected function resolvedFailedPlugins(): array
    {
        $defaults = [
            'install' => [],
            'update' => [],
            'uninstall' => [],
        ];

        return array_merge($defaults, $this->pluginOperation()->getFailed());
    }

    /**
     * Print changed.
     *
     * @param array $changed changed information
     * @return void
     */
    protected function printChangedPlugins(array $changed): void
    {
        if (count($changed['installed'] ?? [])) {
            $this->components->warn('Added plugins:');
            $this->table(
                [
                    'Plugin',
                    'Version',
                ],
                $this->formatPluginVersionRows($changed['installed']),
            );
        }

        if (count($changed['updated'] ?? [])) {
            $this->components->warn('Updated plugins:');
            $this->table(
                [
                    'Plugin',
                    'Version',
                ],
                $this->formatPluginVersionRows($changed['updated']),
            );
        }

        if (count($changed['uninstalled'] ?? [])) {
            $this->components->warn('Deleted plugins:');
            $this->table(
                [
                    'Plugin',
                    'Version',
                ],
                $this->formatPluginVersionRows($changed['uninstalled']),
            );
        }
    }

    /**
     * Print failed.
     *
     * @return void
     */
    protected function printFailedPlugins(): void
    {
        $failed = $this->resolvedFailedPlugins();

        $codes = [
            '401' => 'This is paid plugin. If you have already purchased this plugin, check the \'site_token\' field in your setting file(config/production/xe.php).',
            '403' => 'This is paid plugin. You need to buy it in the Market-place.',
        ];

        $failedPluginGroups = [
            'install' => 'Install failed plugins:',
            'update' => 'Update failed plugins:',
            'uninstall' => 'Uninstall failed plugins:',
        ];

        foreach ($failedPluginGroups as $type => $message) {
            $failedPlugins = $failed[$type] ?? [];

            if (count($failedPlugins) === 0) {
                continue;
            }

            $this->components->warn($message);

            $this->table(
                [
                    'Plugin',
                    'Reason',
                ],
                array_map(
                    fn ($pluginId, $code): array => [
                        $pluginId,
                        $codes[$code] ?? $code,
                    ],
                    array_keys($failedPlugins),
                    $failedPlugins,
                ),
            );
        }
    }

    /**
     * Parse plugin string.
     *
     * @param string $string name and version
     * @return array
     */
    protected function parse(string $string): array
    {
        if (! str_contains($string, ':')) {
            return [
                $string,
                null,
            ];
        }

        return explode(':', $string, 2);
    }

    protected function resolvePluginPackageInfo(string $id, ?string $version = null): array
    {
        if (! $pluginPackageInfo = $this->pluginProvider->find($id)) {
            // 설치할 플러그인[$id]을 자료실에서 찾지 못했습니다.
            throw new Exception(
                'Can not find the plugin('.$id.') that should be installed from the Market-place.',
            );
        }

        $title = $pluginPackageInfo->title;
        $name = $pluginPackageInfo->name;

        if ($version) {
            $releaseData = $this->pluginProvider->findRelease($id, $version);

            if ($releaseData === null) {
                // 플러그인[$id]의 버전[$version]을 자료실에서 찾지 못했습니다.
                throw new Exception(
                    'Can not find version('.$version.') of the plugin('.$id.') that should be installed from the Market-place.',
                );
            }
        }

        $version = $version ?: $pluginPackageInfo->latest_release->version;

        return [
            'id' => $id,
            'name' => $name,
            'version' => $version,
            'title' => $title,
        ];
    }

    private function pluginOperation(): PluginOperation
    {
        $operation = $this->operator->getOperation();

        if (
            ! $operation instanceof PluginOperation
            || $this->operator->getType() !== static::OPERATION_TYPE
        ) {
            throw new RuntimeException(
                'The current operation is not the expected plugin operation.',
            );
        }

        return $operation;
    }

    private function formatPluginVersionRows(array $plugins): array
    {
        return array_map(
            fn ($pluginName, $version): array => [
                $pluginName,
                $version,
            ],
            array_keys($plugins),
            $plugins,
        );
    }
}
