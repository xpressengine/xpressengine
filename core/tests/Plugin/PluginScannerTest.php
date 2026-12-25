<?php

/**
 * Class PluginScannerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Plugin;

use PHPUnit\Framework\TestCase;
use Xpressengine\Plugin\MetaFileReader;
use Xpressengine\Plugin\PluginScanner;

/**
 * Class PluginScannerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginScannerTest extends TestCase
{
    public function test_scan_directory(): void
    {
        $pluginsInfos = $this->makeScanner(__DIR__.'/plugins')
            ->scanDirectory();

        self::assertCount(2, $pluginsInfos);
        self::assertSame(
            'Xpressengine\\Tests\\Plugin\\Sample\\PluginSample',
            $pluginsInfos['plugin_sample']['class'],
        );
        self::assertSame(
            'xe/plugin_sample',
            $pluginsInfos['plugin_sample']['metaData']['name'],
        );
        self::assertSame(
            'Xpressengine\\Tests\\Plugin\\Sample\\PluginSample2',
            $pluginsInfos['plugin_sample2']['class'],
        );
        self::assertSame(
            'xe/plugin_sample2',
            $pluginsInfos['plugin_sample2']['metaData']['name'],
        );
    }

    public function test_scan_directory_specific_plugin(): void
    {
        $pluginsInfos = $this->makeScanner(__DIR__.'/plugins')
            ->scanDirectory('plugin_sample2');

        self::assertCount(1, $pluginsInfos);
        self::assertSame(
            'Xpressengine\\Tests\\Plugin\\Sample\\PluginSample2',
            $pluginsInfos['plugin_sample2']['class'],
        );
        self::assertSame(
            'xe/plugin_sample2',
            $pluginsInfos['plugin_sample2']['metaData']['name'],
        );
    }

    public function test_scan_rejects_missing_plugin(): void
    {
        $this->expectException(\Xpressengine\Plugin\Exceptions\PluginNotFoundException::class);

        $this->makeScanner(__DIR__.'/plugins')
            ->scanDirectory('plugin_sample3');
    }

    public function test_scan_skips_invalid_plugin_files(): void
    {
        self::assertEmpty($this->makeScanner(__DIR__.'/invalid_plugins')->scanDirectory());
    }

    private function makeScanner(string $directory): PluginScanner
    {
        return new PluginScanner(
            new MetaFileReader('composer.json'),
            $directory,
            __DIR__,
        );
    }
}
