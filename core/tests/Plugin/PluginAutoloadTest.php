<?php

/**
 * Class PluginAutoloadTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Plugin;

use Composer\Autoload\ClassLoader;
use ErrorException;
use Exception;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Plugin\AbstractPlugin;
use Xpressengine\Plugin\Exceptions\PluginFileNotFoundException;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginRepository;
use Xpressengine\Plugin\PluginScanner;

/**
 * Class PluginAutoloadTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginAutoloadTest extends TestCase
{
    private string $directory;

    private string $entry;

    private PluginScanner $scanner;

    public function test_missing_entry_blocks_discovery_and_cache_use(): void
    {
        $this->assertSame([], $this->scanner->scanDirectory());
        $this->assertSame([], $this->scanner->scanDirectory('example'));

        $entity = new PluginEntity('example', $this->entry, 'MissingPlugin', []);

        $this->expectException(PluginFileNotFoundException::class);
        $this->expectExceptionMessage($this->entry);

        $entity->getObject();
    }

    public function test_refresh_clears_plugins_on_empty_manifest(): void
    {
        file_put_contents($this->entry, '<?php class CachedExample {}');
        file_put_contents(
            dirname($this->entry).'/composer.json',
            '{"name":"vendor/example","version":"1.0"}',
        );

        $manifest = $this->directory.'/plugins.php';
        $repository = new PluginRepository(new Filesystem(), $this->scanner, $manifest);

        $this->assertSame('1.0', $repository->load()['example']->getVersion());

        unlink($this->entry);

        $cached = new PluginRepository(new Filesystem(), $this->scanner, $manifest);

        $this->assertSame([], $cached->load());
        $this->assertSame([], $repository->load(true));
        $this->assertSame([], (new PluginRepository(
            new Filesystem(),
            $this->scanner,
            $manifest,
        ))->load());
    }

    public function test_metadata_removal_refreshes_without_boot(): void
    {
        $metadata = dirname($this->entry).'/composer.json';
        $marker = $this->directory.'/unexpected-entry-execution';

        file_put_contents(
            $this->entry,
            '<?php file_put_contents('.var_export(
                $marker,
                true,
            ).', "entry"); class MetadataRemovedPlugin {}',
        );

        file_put_contents($metadata, json_encode([
            'name' => 'vendor/example',
            'extra' => [
                'xpressengine' => [
                    'component' => [
                        'widget/example' => [
                            'class' => 'ExampleWidget',
                        ],
                    ],
                ],
            ],
        ]));

        $path = $this->directory.'/plugins.php';
        $repository = new PluginRepository(new Filesystem(), $this->scanner, $path);

        $this->assertArrayHasKey(
            'widget/example',
            $repository->load()['example']->getComponentList(),
        );

        unlink($metadata);

        set_error_handler(static function (
            $severity,
            $message,
            $file,
            $line,
        ) {
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            $cached = new PluginRepository(new Filesystem(), $this->scanner, $path);

            foreach ([
                $cached->load(),
                $repository->load(true),
                (new PluginRepository(
                    new Filesystem(),
                    $this->scanner,
                    $path,
                ))->load(),
            ] as $plugins) {
                $this->assertSame('MetadataRemovedPlugin', $plugins['example']->getClass());
                $this->assertSame([], $plugins['example']->getComponentList());
                $this->assertSame([], $plugins['example']->toArray()['metaData']);
            }
        } finally {
            restore_error_handler();
        }

        $this->assertFileDoesNotExist($marker);

        $this->assertSame([], (new Filesystem())->getRequire($path)['example']['metaData']);

        unlink($this->entry);

        $this->assertSame([], (new PluginRepository(
            new Filesystem(),
            $this->scanner,
            $path,
        ))->load());
        $this->assertSame([], $repository->load(true));
    }

    public function test_incomplete_manifest_is_rebuilt_and_reused(): void
    {
        $manifest = $this->directory.'/plugins.php';

        file_put_contents(
            dirname($this->entry).'/composer.json',
            '{"name":"vendor/example","version":"1.0"}',
        );

        foreach ([
            '',
            '<?php return [',
        ] as $incomplete) {
            file_put_contents($this->entry, '<?php class RecoveredPlugin {}');
            file_put_contents($manifest, $incomplete);

            $repository = new PluginRepository(new Filesystem(), $this->scanner, $manifest);

            $this->assertArrayHasKey('example', $repository->load());

            unlink($this->entry);

            $reader = new PluginRepository(new Filesystem(), $this->scanner, $manifest);

            $this->assertSame([], $reader->load());
        }
    }

    public function test_short_write_preserves_manifest(): void
    {
        $manifest = $this->directory.'/plugins.php';

        file_put_contents($this->entry, '<?php class CachedPlugin {}');
        file_put_contents(
            dirname($this->entry).'/composer.json',
            '{"name":"vendor/example","version":"1.0"}',
        );

        $reader = new PluginRepository(new Filesystem(), $this->scanner, $manifest);

        $this->assertArrayHasKey('example', $reader->load());

        unlink($this->entry);

        $files = new class () extends Filesystem {
            public function put($path, $contents, $lock = false)
            {
                return parent::put($path, substr($contents, 0, 6), $lock);
            }
        };

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Cannot publish the plugin manifest');

        try {
            (new PluginRepository($files, $this->scanner, $manifest))->load(true);
        } finally {
            $this->assertArrayHasKey('example', (new Filesystem())->getRequire($manifest));
        }
    }

    public function test_entry_dependencies_and_classmap_load_once(): void
    {
        $root = dirname($this->entry);
        mkdir($root.'/src');
        mkdir($root.'/first');
        mkdir($root.'/second');
        mkdir($root.'/legacy');

        file_put_contents(
            $root.'/src/Base.php',
            '<?php namespace XeLoaderTest; abstract class Base extends \\Xpressengine\\Plugin\\AbstractPlugin {}',
        );

        file_put_contents(
            $root.'/first/Feature.php',
            '<?php namespace XeLoaderTest\\Parts; trait Feature { public function boot() {} }',
        );

        file_put_contents(
            $root.'/second/Other.php',
            '<?php namespace XeLoaderTest\\Parts; class Other {}',
        );

        file_put_contents($root.'/legacy/classes.php', '<?php class XeLoaderLegacy {}');
        file_put_contents($root.'/bundle.php', '<?php class XeLoaderBundle {}');
        file_put_contents(
            $this->directory.'/Outside.php',
            '<?php namespace XeLoaderOutside; class Outside {}',
        );

        file_put_contents(
            $this->entry,
            '<?php namespace XeLoaderTest; class Entry extends Base { use Parts\\Feature; }',
        );

        $metadata = [
            'autoload' => [
                'psr-4' => [
                    'XeLoaderTest\\' => 'src/',
                    'XeLoaderTest\\Parts\\' => [
                        'first',
                        'second',
                    ],
                    'XeLoaderOutside\\' => '../../',
                ],
                'classmap' => [
                    'legacy/',
                    'bundle.php',
                ],
            ],
        ];

        $before = spl_autoload_functions();

        try {
            $entity = new PluginEntity(
                'example',
                $this->entry,
                'XeLoaderTest\\Entry',
                $metadata,
            );

            $object = $entity->getObject();

            $this->assertInstanceOf('XeLoaderTest\\Base', $object);
            $this->assertSame($object, $entity->getObject());
            $this->assertTrue(class_exists('XeLoaderTest\\Parts\\Other'));
            $this->assertTrue(class_exists('XeLoaderLegacy'));
            $this->assertTrue(class_exists('XeLoaderBundle'));
            $this->assertFalse(class_exists('XeLoaderOutside\\Outside'));

            $registered = spl_autoload_functions();

            $this->assertSame($before, array_slice($registered, 0, count($before)));

            (new PluginEntity(
                'example',
                $this->entry,
                'XeLoaderTest\\Entry',
                $metadata,
            ))->getObject();

            $this->assertSame($registered, spl_autoload_functions());
        } finally {
            foreach (spl_autoload_functions() as $loader) {
                if (! in_array($loader, $before, true)) {
                    spl_autoload_unregister($loader);
                }
            }
        }
    }

    public function test_vendor_bootstraps_once_before_entry(): void
    {
        $root = dirname($this->entry);
        mkdir($root.'/vendor');

        file_put_contents(
            $root.'/vendor/autoload.php',
            <<<'PHP'
<?php
file_put_contents(__DIR__.'/loaded', 'x', FILE_APPEND);
trait XeVendorFeature { public function boot() {} }
PHP,
        );

        file_put_contents($root.'/composer.json', json_encode([
            'autoload' => [
                'files' => [
                    'helpers.php',
                ],
            ],
        ]));

        file_put_contents(
            $root.'/helpers.php',
            '<?php trait XeManifestFeature { use XeVendorFeature; }',
        );

        file_put_contents(
            $this->entry,
            '<?php class XeVendorEntry extends \\Xpressengine\\Plugin\\AbstractPlugin { use XeManifestFeature; }',
        );

        (new PluginEntity('example', $this->entry, 'XeVendorEntry', []))->getObject();
        (new PluginEntity('example', $this->entry, 'XeVendorEntry', []))->getObject();

        $this->assertSame('x', file_get_contents($root.'/vendor/loaded'));
    }

    public function test_manifest_detects_metadata_and_entry_changes(): void
    {
        file_put_contents($this->entry, '<?php class BeforeRefresh {}');

        $metadata = dirname($this->entry).'/composer.json';
        file_put_contents($metadata, '{"name":"vendor/example","version":"1.0"}');

        $path = $this->directory.'/plugins.php';
        $repository = new PluginRepository(new Filesystem(), $this->scanner, $path);

        $this->assertSame('1.0', $repository->load()['example']->getVersion());

        file_put_contents($metadata, '{"name":"vendor/example","version":"2.0"}');
        file_put_contents($this->entry, '<?php class AfterRefresh {}');

        $plugin = (new PluginRepository(
            new Filesystem(),
            $this->scanner,
            $path,
        ))->load()['example'];

        $this->assertSame('2.0', $plugin->getVersion());
        $this->assertSame('AfterRefresh', $plugin->getClass());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    #[DataProvider('incompleteAutoloadMetadata')]
    public function test_entity_copies_lazy_load_helpers_once(array $metadata): void
    {
        $suffix = bin2hex(random_bytes(8));
        $package = 'vendor/xe-manifest-'.$suffix;
        $helper = 'xeManifestHelper'.$suffix;
        $marker = $this->directory.'/manifest-helper-execution';
        $bootMarker = $this->directory.'/manifest-helper-value';
        $entities = [];

        foreach ([
            'first',
            'second',
        ] as $id) {
            $directory = $this->directory.'/plugins/'.$id;
            $class = 'XeManifestEntry'.$id.$suffix;

            mkdir($directory);

            file_put_contents($directory.'/composer.json', json_encode([
                'name' => $package,
                'autoload' => [
                    'files' => [
                        'helpers.php',
                    ],
                ],
            ]));

            file_put_contents(
                $directory.'/helpers.php',
                '<?php function '.$helper.'() { return "manifest helper"; } file_put_contents('.var_export(
                    $marker,
                    true,
                ).', "x", FILE_APPEND);',
            );

            file_put_contents(
                $directory.'/plugin.php',
                '<?php class '.$class
                .' extends \\Xpressengine\\Plugin\\AbstractPlugin { public function boot() { file_put_contents('
                .var_export(
                    $bootMarker,
                    true,
                ).', '.$helper.'()); } }',
            );

            $entities[] = new PluginEntity($id, $directory.'/plugin.php', $class, $metadata);
        }

        $this->scanner->refreshManifest([]);

        $this->assertFileDoesNotExist($marker);

        foreach ($entities as $entity) {
            $this->assertFalse($entity->isActivated());

            $object = $entity->getObject();
            $object->boot();

            $this->assertSame('manifest helper', file_get_contents($bootMarker));
            $this->assertSame($object, $entity->getObject());
        }

        $this->assertSame('x', file_get_contents($marker));
    }

    public static function incompleteAutoloadMetadata(): iterable
    {
        yield 'empty metadata' => [
            [],
        ];
        yield 'missing autoload' => [
            [
                'version' => '1.0',
            ],
        ];

        yield 'missing files' => [
            [
                'autoload' => [
                    'psr-4' => [],
                ],
            ],
        ];

        yield 'empty files' => [
            [
                'autoload' => [
                    'files' => [],
                ],
            ],
        ];
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_fallback_confines_helpers_to_plugin(): void
    {
        $directory = dirname($this->entry);
        $outside = $this->directory.'/outside.php';
        $marker = $this->directory.'/escaped-helper';

        file_put_contents(
            $outside,
            '<?php file_put_contents('.var_export($marker, true).', "escaped");',
        );

        symlink($outside, $directory.'/escape.php');

        file_put_contents($directory.'/composer.json', json_encode([
            'name' => 'vendor/contained-manifest',
            'autoload' => [
                'files' => [
                    '../../outside.php',
                    'escape.php',
                ],
            ],
        ]));

        file_put_contents(
            $this->entry,
            '<?php class XeContainedManifestEntry extends \\Xpressengine\\Plugin\\AbstractPlugin {'
            .' public function boot() {} }',
        );

        $this->assertInstanceOf(
            AbstractPlugin::class,
            (new PluginEntity(
                'example',
                $this->entry,
                'XeContainedManifestEntry',
                [],
            ))->getObject(),
        );
        $this->assertFileDoesNotExist($marker);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_fallback_leaves_root_packages_to_composer(): void
    {
        $package = 'vendor/xe-root-boundary';
        $marker = $this->directory.'/root-package-helper';
        $bootMarker = $this->directory.'/copy-helper-value';
        $root = dirname($this->entry);
        $copy = $this->directory.'/plugins/copy';
        mkdir($copy);

        foreach ([
            $root,
            $copy,
        ] as $directory) {
            file_put_contents($directory.'/composer.json', json_encode([
                'name' => $package,
                'autoload' => [
                    'files' => [
                        'helpers.php',
                    ],
                ],
            ]));

            file_put_contents(
                $directory.'/helpers.php',
                '<?php function xeRootBoundaryHelper() { return "local copy"; } file_put_contents('.var_export(
                    $marker,
                    true,
                ).', "x", FILE_APPEND);',
            );
        }

        file_put_contents(
            $this->entry,
            '<?php class XeRootComposerEntry extends \\Xpressengine\\Plugin\\AbstractPlugin {'
            .' public function boot() {} }',
        );

        file_put_contents(
            $copy.'/plugin.php',
            '<?php class XeLocalComposerEntry extends \\Xpressengine\\Plugin\\AbstractPlugin {'
            .' public function boot() { file_put_contents('
            .var_export(
                $bootMarker,
                true,
            ).', xeRootBoundaryHelper()); } }',
        );

        $vendor = $this->directory.'/vendor';
        mkdir($vendor.'/composer', 0700, true);

        file_put_contents($vendor.'/composer/installed.php', '<?php return '.var_export(
            [
                'root' => [
                    'name' => 'fixture/root',
                ],
                'versions' => [
                    $package => [
                        'pretty_version' => '1.0.0',
                        'version' => '1.0.0.0',
                        'install_path' => $root,
                    ],
                ],
            ],
            true,
        ).';');

        $composer = new ClassLoader($vendor);
        $composer->register();

        (new PluginEntity('example', $this->entry, 'XeRootComposerEntry', []))->getObject();

        $this->assertFileDoesNotExist($marker);

        $object = (new PluginEntity(
            'copy',
            $copy.'/plugin.php',
            'XeLocalComposerEntry',
            [],
        ))->getObject();

        $object->boot();

        $this->assertSame('local copy', file_get_contents($bootMarker));
        $this->assertSame('x', file_get_contents($marker));
    }

    public function test_composer_files_load_once_across_copies(): void
    {
        $package = 'vendor/xe-copy-'.bin2hex(random_bytes(8));
        $identifier = md5($package.':helpers.php');
        $marker = $this->directory.'/autoloaded';

        try {
            foreach ([
                'first',
                'second',
            ] as $id) {
                $directory = $this->directory.'/'.$id;
                mkdir($directory);

                file_put_contents($directory.'/plugin.php', '<?php');
                file_put_contents(
                    $directory.'/helpers.php',
                    '<?php file_put_contents('.var_export(
                        $marker,
                        true,
                    ).', "x", FILE_APPEND);',
                );

                $entity = new PluginEntity(
                    $id,
                    $directory.'/plugin.php',
                    'UnusedClass',
                    [
                        'name' => $package,
                        'autoload' => [
                            'files' => [
                                'helpers.php',
                            ],
                        ],
                    ],
                );

                (new ReflectionMethod($entity, 'registerPluginAutoload'))->invoke($entity);
            }

            $this->assertSame('x', file_get_contents($marker));
        } finally {
            unset($GLOBALS['__composer_autoload_files'][$identifier]);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/xe-loader-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/plugins/example', 0700, true);

        $this->entry = $this->directory.'/plugins/example/plugin.php';

        $this->scanner = new PluginScanner(
            new MetaFileReader('composer.json'),
            $this->directory.'/plugins',
            $this->directory,
        );
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->directory);

        parent::tearDown();
    }
}
