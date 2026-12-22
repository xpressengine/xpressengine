<?php

namespace Xpressengine\Tests\Plugin;

use Exception;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Xpressengine\Plugin\Exceptions\PluginFileNotFoundException;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginRepository;
use Xpressengine\Plugin\PluginScanner;

class PluginAutoloadTest extends TestCase
{
    private string $directory;

    private string $entry;

    private PluginScanner $scanner;

    public function testMissingEntryIsNotDiscoveredAndThrowsForCachedEntity(): void
    {
        $this->assertSame([], $this->scanner->scanDirectory());
        $this->assertSame([], $this->scanner->scanDirectory('example'));
        $entity = new PluginEntity('example', $this->entry, 'MissingPlugin', []);
        $this->expectException(PluginFileNotFoundException::class);
        $this->expectExceptionMessage($this->entry);
        $entity->getObject();
    }

    public function testRefreshDropsRemovedPluginsEvenWhenTheManifestBecomesEmpty(): void
    {
        file_put_contents($this->entry, '<?php class CachedExample {}');
        file_put_contents(dirname($this->entry).'/composer.json', '{"name":"vendor/example","version":"1.0"}');
        $manifest = $this->directory.'/plugins.php';
        $repository = new PluginRepository(new Filesystem, $this->scanner, $manifest);
        $this->assertSame('1.0', $repository->load()['example']->getVersion());

        unlink($this->entry);
        $cached = new PluginRepository(new Filesystem, $this->scanner, $manifest);
        $this->assertSame([], $cached->load());
        $this->assertSame([], $repository->load(true));
        $this->assertSame([], (new PluginRepository(new Filesystem, $this->scanner, $manifest))->load());
    }

    public function testIncompleteManifestIsRebuiltAndReused(): void
    {
        $manifest = $this->directory.'/plugins.php';
        file_put_contents(dirname($this->entry).'/composer.json', '{"name":"vendor/example","version":"1.0"}');

        foreach ([
            '',
            '<?php return [',
        ] as $incomplete) {
            file_put_contents($this->entry, '<?php class RecoveredPlugin {}');
            file_put_contents($manifest, $incomplete);
            $repository = new PluginRepository(new Filesystem, $this->scanner, $manifest);
            $this->assertArrayHasKey('example', $repository->load());

            unlink($this->entry);
            $reader = new PluginRepository(new Filesystem, $this->scanner, $manifest);
            $this->assertSame([], $reader->load());
        }
    }

    public function testShortWriteLeavesPreviousManifestAvailableToOtherReaders(): void
    {
        $manifest = $this->directory.'/plugins.php';
        file_put_contents($this->entry, '<?php class CachedPlugin {}');
        file_put_contents(dirname($this->entry).'/composer.json', '{"name":"vendor/example","version":"1.0"}');
        $reader = new PluginRepository(new Filesystem, $this->scanner, $manifest);
        $this->assertArrayHasKey('example', $reader->load());
        unlink($this->entry);

        $files = new class extends Filesystem
        {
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
            $this->assertArrayHasKey('example', (new Filesystem)->getRequire($manifest));
        }
    }

    public function testEntryDependenciesAndClassmapLoadOnceAcrossEntities(): void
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
        file_put_contents($root.'/second/Other.php', '<?php namespace XeLoaderTest\\Parts; class Other {}');
        file_put_contents($root.'/legacy/classes.php', '<?php class XeLoaderLegacy {}');
        file_put_contents($root.'/bundle.php', '<?php class XeLoaderBundle {}');
        file_put_contents($this->directory.'/Outside.php', '<?php namespace XeLoaderOutside; class Outside {}');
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
            $entity = new PluginEntity('example', $this->entry, 'XeLoaderTest\\Entry', $metadata);
            $object = $entity->getObject();
            $this->assertInstanceOf('XeLoaderTest\\Base', $object);
            $this->assertSame($object, $entity->getObject());
            $this->assertTrue(class_exists('XeLoaderTest\\Parts\\Other'));
            $this->assertTrue(class_exists('XeLoaderLegacy'));
            $this->assertTrue(class_exists('XeLoaderBundle'));
            $this->assertFalse(class_exists('XeLoaderOutside\\Outside'));
            $registered = spl_autoload_functions();
            $this->assertSame($before, array_slice($registered, 0, count($before)));
            (new PluginEntity('example', $this->entry, 'XeLoaderTest\\Entry', $metadata))->getObject();
            $this->assertSame($registered, spl_autoload_functions());
        } finally {
            foreach (spl_autoload_functions() as $loader) {
                if (! in_array($loader, $before, true)) {
                    spl_autoload_unregister($loader);
                }
            }
        }
    }

    public function testVendorBootstrapRunsBeforeEntryAndOnlyOnceAcrossEntities(): void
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
        file_put_contents(
            $this->entry,
            '<?php class XeVendorEntry extends \\Xpressengine\\Plugin\\AbstractPlugin { use XeVendorFeature; }',
        );

        (new PluginEntity('example', $this->entry, 'XeVendorEntry', []))->getObject();
        (new PluginEntity('example', $this->entry, 'XeVendorEntry', []))->getObject();
        $this->assertSame('x', file_get_contents($root.'/vendor/loaded'));
    }

    public function testCachedManifestTracksChangedMetadataAndEntryWithoutForcedRefresh(): void
    {
        file_put_contents($this->entry, '<?php class BeforeRefresh {}');
        $metadata = dirname($this->entry).'/composer.json';
        file_put_contents($metadata, '{"name":"vendor/example","version":"1.0"}');
        $path = $this->directory.'/plugins.php';
        $repository = new PluginRepository(new Filesystem, $this->scanner, $path);
        $this->assertSame('1.0', $repository->load()['example']->getVersion());

        file_put_contents($metadata, '{"name":"vendor/example","version":"2.0"}');
        file_put_contents($this->entry, '<?php class AfterRefresh {}');
        $plugin = (new PluginRepository(new Filesystem, $this->scanner, $path))->load()['example'];
        $this->assertSame('2.0', $plugin->getVersion());
        $this->assertSame('AfterRefresh', $plugin->getClass());
    }

    public function testComposerFilesAreDeduplicatedAcrossPluginCopies(): void
    {
        $package = 'vendor/xe-copy-'.bin2hex(random_bytes(8));
        $identifier = md5($package.':helpers.php');
        $marker = $this->directory.'/autoloaded';
        try {
            foreach (['first', 'second'] as $id) {
                $directory = $this->directory.'/'.$id;
                mkdir($directory);
                file_put_contents($directory.'/plugin.php', '<?php');
                file_put_contents($directory.'/helpers.php', '<?php file_put_contents('.var_export($marker, true).', "x", FILE_APPEND);');
                $entity = new class($id, $directory.'/plugin.php', 'UnusedClass', [
                    'name' => $package,
                    'autoload' => ['files' => ['helpers.php']],
                ]) extends PluginEntity {
                    public function loadAutoload(): void
                    {
                        $this->registerPluginAutoload();
                    }
                };
                $entity->loadAutoload();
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
        (new Filesystem)->deleteDirectory($this->directory);
        parent::tearDown();
    }
}
