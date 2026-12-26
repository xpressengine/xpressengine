<?php

/**
 * Class PluginHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Plugin;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\View\Factory as ViewFactory;
use InvalidArgumentException;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use RuntimeException;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Foundation\Application;
use Xpressengine\Plugin\AbstractPlugin;
use Xpressengine\Plugin\Dependencies\PluginDependencyGraph;
use Xpressengine\Plugin\Dependencies\PluginDependencyGuard;
use Xpressengine\Plugin\Exceptions\PluginDependencyException;
use Xpressengine\Plugin\PluginCollection;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Plugin\PluginRepository;
use ZipArchive;

/**
 * Class PluginHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginHandlerTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_upload_rejects_bad_packages_and_linked_paths(): void
    {
        $previous = Container::getInstance();
        $directory = sys_get_temp_dir().'/xe-plugin-test-'.bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        $files = new Filesystem();

        try {
            $app = $this->makeApp();
            $app->instance('config', new Repository());
            $app->instance('files', $files);
            $app->instance('path.privates', $directory.'/privates');
            $app->instance('path.plugins', $directory.'/plugins');
            $handler = $this->getHandler(app: $app);
            $archive = $directory.'/upload.zip';
            $valid = '{"name":"xpressengine-plugin/example","type":"xpressengine-plugin"}';
            $entry = ['plugin.php' => '<?php'];
            $package = $entry + ['composer.json' => $valid];

            foreach ([
                'missing type' => $entry + ['composer.json' => '{"name":"xpressengine-plugin/example"}'],
                'wrong type' => $entry + ['composer.json' => '{"name":"xpressengine-plugin/example","type":"library"}'],
                'invalid name' => $entry + ['composer.json' => str_replace('example', '../outside', $valid)],
                'trailing dot' => $entry + ['composer.json' => str_replace('example', 'example.', $valid)],
                'empty entry' => ['plugin.php' => ''] + $package,
                'mixed roots' => [
                    'composer.json' => $valid,
                    'package/composer.json' => $valid,
                    'package/plugin.php' => '<?php',
                ],
                'linked root' => $package,
                'linked target' => $package,
            ] as $case => $entries) {
                $zip = new ZipArchive();

                self::assertTrue($zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE));

                foreach ($entries as $name => $contents) {
                    $zip->addFromString($name, $contents);
                }

                self::assertTrue($zip->close());

                if ($case === 'linked root') {
                    mkdir($directory.'/outside');

                    self::assertTrue(symlink($directory.'/outside', $directory.'/privates'));
                } elseif ($case === 'linked target') {
                    unlink($directory.'/privates');
                    mkdir($directory.'/plugins');

                    self::assertTrue(symlink($directory.'/missing', $directory.'/plugins/example'));
                }

                try {
                    $handler->uploadPlugin(
                        new UploadedFile(
                            $archive,
                            'plugin.zip',
                            test: true,
                        ),
                    );

                    self::fail('Published invalid plugin: '.$case);
                } catch (InvalidArgumentException|RuntimeException) {
                    self::assertDirectoryDoesNotExist($directory.'/privates/example', $case);
                    self::assertDirectoryDoesNotExist($directory.'/outside/example', $case);
                }
            }
        } finally {
            Container::setInstance($previous);
            $files->deleteDirectory($directory);
        }
    }

    public function test_upload_installs_only_validated_root(): void
    {
        $previous = Container::getInstance();
        $directory = sys_get_temp_dir().'/xe-plugin-test-'.bin2hex(random_bytes(8));
        mkdir($directory, 0700);

        $files = new Filesystem();

        try {
            $app = $this->makeApp();
            $app->instance('config', new Repository());
            $app->instance('files', $files);
            $app->instance('path.privates', $directory.'/privates');
            $app->instance('path.plugins', $directory.'/plugins');

            $handler = $this->getHandler(app: $app);
            $archive = $directory.'/upload.zip';
            $zip = new ZipArchive();

            self::assertTrue($zip->open($archive, ZipArchive::CREATE));

            $zip->addEmptyDir('package');
            $zip->addFromString(
                'package/composer.json',
                '{"name":"xpressengine-plugin/example","type":"xpressengine-plugin"}',
            );

            $zip->addFromString('package/plugin.php', '<?php');
            $zip->addFromString('package/vendor/example.txt', 'excluded');

            self::assertTrue($zip->close());

            $upload = new UploadedFile(
                $archive,
                'bundle.zip',
                test: true,
            );

            config(['xe.zip.max_archive_bytes' => filesize($archive) - 1]);

            try {
                $handler->uploadPlugin($upload);

                self::fail('Oversized plugin was installed.');
            } catch (RuntimeException $error) {
                self::assertStringContainsString('size limit', $error->getMessage());
            }

            self::assertDirectoryDoesNotExist($directory.'/privates');

            config(['xe.zip.max_archive_bytes' => filesize($archive)]);

            self::assertSame('example', $handler->uploadPlugin($upload));

            $installed = $directory.'/privates/example';

            self::assertSame('<?php', file_get_contents($installed.'/plugin.php'));
            self::assertDirectoryDoesNotExist($installed.'/vendor');

            config(['xe.zip.max_archive_bytes' => 1_024 * 1_024]);

            foreach ([
                '../outside.txt',
                '/absolute.txt',
                'C:/absolute.txt',
                'nested\\..\\outside.txt',
                'link',
                '.htaccess',
                'WEB.CONFIG',
                'nested/.htaccess',
                'nested/.user.ini',
                'nested/.git/config',
                '.env',
            ] as $blockedPath) {
                self::assertTrue($zip->open($archive, ZipArchive::OVERWRITE));

                $zip->addFromString('plugin.php', 'replacement');
                $zip->addFromString(
                    'composer.json',
                    '{"name":"xpressengine-plugin/other","type":"xpressengine-plugin"}',
                );

                $zip->addFromString($blockedPath, 'unsafe');

                if ($blockedPath === 'link') {
                    self::assertTrue($zip->setExternalAttributesName('link', ZipArchive::OPSYS_UNIX, 0120_777 << 16));
                }

                self::assertTrue($zip->close());

                try {
                    $handler->uploadPlugin($upload);

                    self::fail('Unsafe plugin archive was installed: '.$blockedPath);
                } catch (RuntimeException $error) {
                    self::assertStringContainsString('Unsafe zip entry', $error->getMessage());
                    self::assertStringNotContainsString($directory, $error->getMessage());
                }
            }

            self::assertSame(
                [
                    '.',
                    '..',
                    'example',
                ],
                scandir($directory.'/privates'),
            );

            self::assertSame('<?php', file_get_contents($installed.'/plugin.php'));
        } finally {
            Container::setInstance($previous);

            $files->deleteDirectory($directory);
        }
    }

    public function test_is_activated()
    {
        $pluginId = 'plugin_sample';

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')
            ->once()
            ->andReturn([]);

        $handler = $this->getHandler($repo);

        $this->assertFalse($handler->isActivated($pluginId));

        $entity = $this->makeEntity(PluginHandler::STATUS_ACTIVATED);

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')
            ->once()
            ->andReturn(['plugin_sample' => $entity]);

        $handler = $this->getHandler($repo);

        $this->assertTrue($handler->isActivated($pluginId));
    }

    /**
     * @return void
     */
    public function test_activation_rejects_missing_plugin()
    {
        $pluginId = 'plugin_sample';

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')
            ->once()
            ->andReturn([]);

        $handler = $this->getHandler($repo);

        $this->expectException(\Xpressengine\Plugin\Exceptions\PluginNotFoundException::class);

        $handler->activatePlugin($pluginId);
    }

    /**
     * @return void
     */
    public function test_activation_rejects_active_plugin()
    {
        $pluginId = 'plugin_sample';

        $entity = $this->makeEntity(PluginHandler::STATUS_ACTIVATED);

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')
            ->once()
            ->andReturn(['plugin_sample' => $entity]);

        $handler = $this->getHandler($repo);

        $this->expectException(
            \Xpressengine\Plugin\Exceptions\PluginAlreadyActivatedException::class,
        );

        $handler->activatePlugin($pluginId);
    }

    public function test_activation_reports_all_prerequisites(): void
    {
        $target = $this->makeEntity(metaData: [
            'require' => [
                'xpressengine-plugin/board' => '*',
                'xpressengine-plugin/comment' => '^1',
                'xpressengine-plugin/banner' => '^3',
            ],
        ]);

        $board = $this->makeEntity(
            metaData: [
                'require' => [
                    'xpressengine-plugin/plugin_sample' => '*',
                    'xpressengine-plugin/comment' => '^2 || ^3',
                    'xpressengine-plugin/banner' => '^3',
                ],
            ],
            id: 'board',
        );

        $comment = $this->makeEntity(
            PluginHandler::STATUS_ACTIVATED,
            metaData: ['version' => '1.8.0'],
            id: 'comment',
        );

        $repo = $this->makeRepository();

        $repo->shouldReceive('load')
            ->once()
            ->andReturn([
                'plugin_sample' => $target,
                'board' => $board,
                'comment' => $comment,
            ]);

        $handler = $this->getHandler($repo);

        try {
            $handler->activatePlugin('plugin_sample');

            self::fail('Dependencies must be checked before loading the plugin.');
        } catch (PluginDependencyException $e) {
            $message = $e->getMessage();

            self::assertStringContainsString('Install banner (^3)', $message);
            self::assertSame(1, substr_count($message, 'banner'));
            self::assertStringContainsString('Activate board', $message);
            self::assertStringContainsString('Update comment (1.8.0 → ^2 || ^3)', $message);
            self::assertSame(1, substr_count($message, 'plugin_sample'));
        }

        self::assertFalse($target->isActivated());
    }

    public function test_detached_plugin_lists_direct_dependencies(): void
    {
        $target = $this->makeEntity(metaData: [
            'require' => [
                'php' => '>=8.3',
                'vendor/board' => '^2.0',
                'xpressengine-plugin/missing' => '*',
            ],
        ]);

        $board = $this->makeEntity(
            metaData: [
                'name' => 'vendor/board',
                'require' => [
                    'xpressengine-plugin/comment' => '*',
                ],
            ],
            id: 'board',
        );

        $repo = $this->makeRepository();

        $repo->shouldReceive('load')
            ->once()
            ->andReturn([
                'board' => $board,
                'comment' => $this->makeEntity(id: 'comment'),
            ]);

        self::assertSame(
            ['board' => $board],
            $this->getHandler($repo)
                ->getDependencies($target),
        );
    }

    /**
     * @return void
     */
    public function test_activate_plugin()
    {
        $pluginId = 'plugin_sample';
        $entity = $this->makeEntity(
            PluginHandler::STATUS_DEACTIVATED,
            new PluginHandlerTestPlugin(),
            [
                'version' => '1.0',
                'require' => [
                    'xpressengine-plugin/comment' => '^1.3 || ^2',
                ],
            ],
            '0.9',
        );

        $comment = $this->makeEntity(
            PluginHandler::STATUS_ACTIVATED,
            metaData: [
                'version' => '2.4.1',
                'require' => [
                    'xpressengine-plugin/plugin_sample' => '*',
                ],
            ],
            id: 'comment',
        );

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')
            ->once()
            ->andReturn([$pluginId => $entity, 'comment' => $comment]);

        $app = $this->makeApp();
        $handler = $this->getHandler(
            repo: $repo,
            app: $app,
        );

        $config = $this->setConfig($handler);

        $config->shouldReceive('getVal')
            ->with('plugin.list', [])
            ->once()
            ->andReturn([
                $pluginId => [],
            ]);

        $config->shouldReceive('setVal')
            ->withAnyArgs()
            ->once()
            ->andReturnNull();

        $handler->activatePlugin($pluginId);

        self::assertSame(PluginHandler::STATUS_ACTIVATED, $entity->getStatus());
        self::assertSame('1.0', $entity->getInstalledVersion());
    }

    /**
     * @return void
     */
    public function test_deactivation_rejects_inactive_plugin()
    {
        $pluginId = 'plugin_sample';

        $entity = $this->makeEntity(PluginHandler::STATUS_DEACTIVATED);

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')
            ->once()
            ->andReturn(['plugin_sample' => $entity]);

        $handler = $this->getHandler($repo);

        $this->expectException(
            \Xpressengine\Plugin\Exceptions\PluginAlreadyDeactivatedException::class,
        );

        $handler->deactivatePlugin($pluginId);
    }

    public function test_active_dependents_block_indirect_removal(): void
    {
        $target = $this->makeEntity(
            PluginHandler::STATUS_ACTIVATED,
            metaData: [
                'require' => [
                    'xpressengine-plugin/together' => '*',
                ],
            ],
        );

        $plugins = [
            'plugin_sample' => $target,
            'board' => $this->makeEntity(
                PluginHandler::STATUS_ACTIVATED,
                metaData: [
                    'require' => [
                        'xpressengine-plugin/plugin_sample' => '*',
                    ],
                ],
                id: 'board',
            ),
            'inactive' => $this->makeEntity(
                metaData: [
                    'require' => [
                        'xpressengine-plugin/plugin_sample' => '*',
                    ],
                ],
                id: 'inactive',
            ),
            'together' => $this->makeEntity(
                PluginHandler::STATUS_ACTIVATED,
                metaData: [
                    'require' => [
                        'xpressengine-plugin/inactive' => '*',
                    ],
                ],
                id: 'together',
            ),
        ];

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')
            ->once()
            ->andReturn($plugins);

        $handler = $this->getHandler($repo);

        try {
            $handler->deactivatePlugin('plugin_sample');

            self::fail('Direct and transitive active dependents must block deactivation.');
        } catch (PluginDependencyException $e) {
            self::assertStringContainsString('board', $e->getMessage());
            self::assertSame(1, substr_count($e->getMessage(), 'together'));
            self::assertStringNotContainsString('inactive', $e->getMessage());
        }

        self::assertTrue($target->isActivated());

        $guard = new PluginDependencyGuard(new PluginDependencyGraph($plugins));

        try {
            $guard->assertCanDeactivate('plugin_sample', ['board', 'inactive']);

            self::fail('Selected plugins must not hide unselected transitive dependents.');
        } catch (PluginDependencyException $e) {
            self::assertStringContainsString('together', $e->getMessage());
            self::assertStringNotContainsString('board', $e->getMessage());
        }

        $target->setStatus(PluginHandler::STATUS_DEACTIVATED);

        try {
            $handler->uninstallPlugin('plugin_sample');

            self::fail('Uninstalling an inactive plugin must still protect active dependents.');
        } catch (PluginDependencyException $e) {
            self::assertStringContainsString(
                'Cannot uninstall plugin_sample',
                $e->getMessage(),
            );
            self::assertStringContainsString('board', $e->getMessage());
            self::assertSame(1, substr_count($e->getMessage(), 'together'));
            self::assertStringNotContainsString('inactive', $e->getMessage());
        }
    }

    public function test_only_active_dependents_block_deactivation(): void
    {
        $target = $this->makeEntity(
            PluginHandler::STATUS_ACTIVATED,
            new PluginHandlerTestPlugin(),
            ['name' => 'xpressengine-plugin/plugin_sample'],
            '1.0',
        );

        $dependent = new PluginEntity(
            'board',
            __DIR__.'/plugins/board/plugin.php',
            PluginHandlerTestPlugin::class,
            [
                'require' => [
                    'xpressengine-plugin/plugin_sample' => '*',
                ],
            ],
        );

        $dependent->setStatus(PluginHandler::STATUS_ACTIVATED);

        $repo = $this->makeRepository();

        $repo->shouldReceive('load')
            ->once()
            ->andReturn([
                'plugin_sample' => $target,
                'board' => $dependent,
            ]);

        $handler = $this->getHandler($repo);

        try {
            $handler->deactivatePlugin('plugin_sample');

            self::fail('An active plugin still requires plugin_sample.');
        } catch (PluginDependencyException $e) {
            self::assertStringContainsString('plugin_sample', $e->getMessage());
            self::assertStringContainsString('Deactivate board first', $e->getMessage());
        }

        self::assertSame(PluginHandler::STATUS_ACTIVATED, $target->getStatus());

        $dependent->setStatus(PluginHandler::STATUS_DEACTIVATED);
        $config = $this->setConfig($handler);

        $config->shouldReceive('getVal')
            ->once()
            ->with('plugin.list', [])
            ->andReturn([
                'plugin_sample' => [],
            ]);

        $config->shouldReceive('setVal')->once();
        $handler->deactivatePlugin('plugin_sample');

        self::assertSame(PluginHandler::STATUS_DEACTIVATED, $target->getStatus());
    }

    /**
     * @return void
     */
    public function test_deactivate_plugin()
    {
        $pluginId = 'plugin_sample';

        $entity = $this->makeEntity(
            PluginHandler::STATUS_ACTIVATED,
            new PluginHandlerTestPlugin(),
            ['version' => '1.0'],
            '0.9',
        );

        $repo = $this->makeRepository();
        $repo->shouldReceive('load')
            ->once()
            ->andReturn([$pluginId => $entity]);

        $handler = $this->getHandler($repo);
        $config = $this->setConfig($handler);

        $config->shouldReceive('getVal')
            ->with('plugin.list', [])
            ->once()
            ->andReturn([
                $pluginId => [],
            ]);

        $config->shouldReceive('setVal')
            ->withAnyArgs()
            ->once()
            ->andReturnNull();

        $handler->deactivatePlugin($pluginId);

        self::assertSame(PluginHandler::STATUS_DEACTIVATED, $entity->getStatus());
    }

    /**
     * makeCollection
     *
     * @return PluginRepository&MockInterface
     */
    private function makeRepository()
    {
        return Mockery::mock('\Xpressengine\Plugin\PluginRepository');
    }

    /**
     * @return ViewFactory&MockInterface
     */
    private function makeViewFactory()
    {
        return Mockery::mock(
            '\Illuminate\View\Factory',
            [
                'addNamespace' => null,
            ],
        );
    }

    /**
     * makeRegister
     *
     * @return PluginRegister&MockInterface
     */
    private function makeRegister()
    {
        return Mockery::mock(
            '\Xpressengine\Plugin\PluginRegister',
            [
                'addByEntity' => null,
            ],
        );
    }

    private function makeApp(): Application
    {
        $app = new Application(__DIR__);
        $app->instance('path.plugins', __DIR__.'/plugins');

        return $app;
    }

    private function makeEntity(
        string $status = PluginHandler::STATUS_DEACTIVATED,
        ?AbstractPlugin $object = null,
        array $metaData = [],
        ?string $installedVersion = null,
        string $id = 'plugin_sample',
    ): PluginEntity {
        $entity = new PluginEntity(
            $id,
            __DIR__.'/plugins/'.$id.'/plugin.php',
            PluginHandlerTestPlugin::class,
            $metaData + ['name' => 'xpressengine-plugin/'.$id],
            $object,
        );

        $entity->setStatus($status);
        $entity->setInstalledVersion($installedVersion);

        return $entity;
    }

    /**
     * @return PluginProvider&MockInterface
     */
    private function makeProvider()
    {
        return Mockery::mock(\Xpressengine\Plugin\PluginProvider::class);
    }

    /**
     * @return ConfigManager&MockInterface
     */
    private function setConfig($handler)
    {
        /** @var ConfigManager&MockInterface $config */
        $config = Mockery::mock('\Xpressengine\Config\ConfigManager');
        $handler->setConfig($config);

        return $config;
    }

    private function getHandler(
        $repo = null,
        $provider = null,
        $factory = null,
        $register = null,
        $app = null,
    ) {
        if ($repo === null) {
            $repo = $this->makeRepository();
        }

        if ($provider === null) {
            $provider = $this->makeProvider();
        }

        if ($factory === null) {
            $factory = $this->makeViewFactory();
        }

        if ($register === null) {
            $register = $this->makeRegister();
        }

        if ($app === null) {
            $app = $this->makeApp();
        }

        /** @var ConfigManager&MockInterface $collectionConfig */
        $collectionConfig = Mockery::mock('\Xpressengine\Config\ConfigManager');
        $collectionConfig->shouldReceive('getVal')->andReturn([]);
        PluginCollection::setConfig($collectionConfig);

        return new PluginHandler($repo, $provider, $factory, $register, $app);
    }
}

/**
 * Class PluginHandlerTestPlugin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginHandlerTestPlugin extends AbstractPlugin
{
    public function boot()
    {
    }
}
