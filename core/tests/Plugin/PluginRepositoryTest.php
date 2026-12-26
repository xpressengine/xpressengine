<?php

/**
 * Class PluginRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Plugin;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginRepository;
use Xpressengine\Plugin\PluginScanner;

/**
 * Class PluginRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginRepositoryTest extends TestCase
{
    private const string THEME_ID = 'settingsTheme/shop@manage';

    private const array THEME = ['class' => 'Example\\ShopAdminTheme'];

    private const string ENTRY = '<?php namespace Example; final class Plugin {}';

    private Filesystem $files;

    private PluginScanner $scanner;

    private string $root;

    private string $pluginPath;

    private string $metadataPath;

    private string $cache;

    #[DataProvider('metadataTimestampOffsets')]
    public function test_theme_refresh_ignores_unchanged_timestamp(
        int $offset,
    ): void {
        $timestamp = 1_700_000_000;
        $updatedMetadata = $this->themeMetadata();

        $this->files->put(
            $this->metadataPath,
            str_pad('{"name":"example/shop"}', strlen($updatedMetadata)),
        );

        self::assertTrue(touch($this->metadataPath, $timestamp));

        $before = $this->repository()->load();

        self::assertSame([], $before['shop']->getComponentList('settingsTheme'));

        $this->files->put($this->metadataPath, $updatedMetadata);

        self::assertTrue(touch($this->metadataPath, $timestamp + $offset));
        self::assertTrue(touch($this->cache, $timestamp));

        clearstatcache();

        self::assertSame(
            $timestamp + $offset,
            $this->files->lastModified($this->metadataPath),
        );
        self::assertSame($timestamp, $this->files->lastModified($this->cache));

        $after = $this->repository()->load();

        self::assertSame(
            [self::THEME_ID => self::THEME],
            $after['shop']->getComponentList('settingsTheme'),
        );
    }

    public static function metadataTimestampOffsets(): iterable
    {
        yield 'unchanged timestamp' => [0];
        yield 'older timestamp' => [-60];
    }

    public function test_timestamp_only_changes_reuse_manifest(): void
    {
        $this->files->put($this->metadataPath, $this->themeMetadata());

        $this->repository()->load();

        $timestamp = 1_700_000_000;

        self::assertTrue(touch($this->cache, $timestamp));
        self::assertTrue(touch($this->metadataPath, $timestamp + 60));

        clearstatcache();

        $after = $this->repository()->load();

        self::assertSame(
            [self::THEME_ID => self::THEME],
            $after['shop']->getComponentList('settingsTheme'),
        );
        self::assertSame($timestamp, $this->files->lastModified($this->cache));
    }

    public function test_older_metadata_rebuilds_legacy_manifest(): void
    {
        $this->files->put($this->metadataPath, $this->themeMetadata());

        $legacy = [
            'shop' => [
                'class' => 'Example\\Plugin',
                'path' => 'plugins/shop/plugin.php',
                'metaData' => [
                    'name' => 'example/shop',
                ],
            ],
        ];

        $this->files->put($this->cache, '<?php return '.var_export($legacy, true).';');

        self::assertTrue(touch($this->metadataPath, 1_700_000_000));
        self::assertTrue(touch($this->cache, 1_700_000_060));

        clearstatcache();

        $after = $this->repository()->load();

        self::assertSame(
            [self::THEME_ID => self::THEME],
            $after['shop']->getComponentList('settingsTheme'),
        );
    }

    public function test_source_removal_clears_cache_and_memory(): void
    {
        $this->files->put($this->metadataPath, $this->themeMetadata());

        $repository = $this->repository();

        self::assertSame([self::THEME_ID => self::THEME], $repository->load()['shop']
            ->getComponentList('settingsTheme'));

        self::assertTrue($this->files->delete($this->metadataPath));
        self::assertSame(
            [],
            $this->repository()->load()['shop']->getComponentList('settingsTheme'),
        );

        self::assertTrue($this->files->delete($this->pluginPath.'/plugin.php'));
        self::assertSame([], $this->repository()->load());
        self::assertSame([], $repository->load(true));

        $this->files->put($this->pluginPath.'/plugin.php', self::ENTRY);

        self::assertArrayHasKey('shop', $this->repository()->load());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem();
        $this->root = sys_get_temp_dir().'/xe-plugin-manifest-'.bin2hex(random_bytes(8));
        $pluginDirectory = $this->root.'/plugins';
        $this->pluginPath = $pluginDirectory.'/shop';
        $this->metadataPath = $this->pluginPath.'/composer.json';
        $this->cache = $this->root.'/plugins.php';

        $this->files->ensureDirectoryExists($this->pluginPath);
        $this->files->put($this->pluginPath.'/plugin.php', self::ENTRY);
        $this->files->put($this->metadataPath, '{"name":"example/shop"}');

        $this->scanner = new PluginScanner(
            new MetaFileReader('composer.json'),
            $pluginDirectory,
            $this->root,
        );
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->root);

        parent::tearDown();
    }

    private function themeMetadata(): string
    {
        return json_encode(
            [
                'name' => 'example/shop',
                'extra' => [
                    'xpressengine' => [
                        'component' => [
                            self::THEME_ID => self::THEME,
                        ],
                    ],
                ],
            ],
            JSON_THROW_ON_ERROR,
        );
    }

    private function repository(): PluginRepository
    {
        return new PluginRepository($this->files, $this->scanner, $this->cache);
    }
}
