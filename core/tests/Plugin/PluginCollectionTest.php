<?php

/**
 * Class PluginCollectionTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Plugin;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Plugin\PluginCollection;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler as Plugin;

/**
 * Class PluginCollectionTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginCollectionTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_initialize_with_refresh()
    {
        /** @var ConfigManager&MockInterface $configs */
        $configs = Mockery::mock('Xpressengine\Config\ConfigManager');

        $configs->shouldReceive('getVal')
            ->once()
            ->with('plugin.list', [])
            ->andReturn([
                'plugin_sample' => [
                    'status' => Plugin::STATUS_ACTIVATED,
                    'version' => '2.0.0',
                ],
                'missing_plugin' => [
                    'status' => Plugin::STATUS_ACTIVATED,
                    'version' => '1.0.0',
                ],
            ]);

        PluginCollection::setConfig($configs);

        $plugins = [
            'plugin_sample' => new PluginEntity('plugin_sample', 'sample.php', 'Sample', []),
            'plugin_sample2' => new PluginEntity('plugin_sample2', 'sample2.php', 'Sample2', []),
        ];

        $collection = new PluginCollection($plugins);

        $this->assertSame($plugins, $collection->getList());
        $this->assertSame(Plugin::STATUS_ACTIVATED, $plugins['plugin_sample']->getStatus());
        $this->assertSame('2.0.0', $plugins['plugin_sample']->getInstalledVersion());
        $this->assertSame(
            Plugin::STATUS_DEACTIVATED,
            $plugins['plugin_sample2']->getStatus(),
        );
        $this->assertNull($plugins['plugin_sample2']->getInstalledVersion());

        $plugins['plugin_sample']->setStatus(Plugin::STATUS_DEACTIVATED);
        $plugins['plugin_sample']->setInstalledVersion('0.0.0');

        $collection->initialize();

        $this->assertSame(Plugin::STATUS_ACTIVATED, $plugins['plugin_sample']->getStatus());
        $this->assertSame('2.0.0', $plugins['plugin_sample']->getInstalledVersion());
        $this->assertNull($collection->get('missing_plugin'));
    }

    public function test_fetch_plugins()
    {
        $plugins = $this->getPluginInfos();
        $inactive = $this->getMockBuilder(PluginEntityStub::class)
            ->setConstructorArgs([
                'plugin_sample2',
                __DIR__.'/plugins/plugin_sample2/plugin.php',
                'Xpressengine\Tests\Plugin\Sample\PluginSample2',
            ])
            ->onlyMethods(['getStatus', 'getComponentList'])
            ->getMock();

        $inactive->expects($this->atLeastOnce())
            ->method('getStatus')
            ->willReturn(Plugin::STATUS_DEACTIVATED);

        $inactive->expects($this->once())
            ->method('getComponentList')
            ->with('menu')
            ->willReturn([]);

        $plugins['plugin_sample2'] = $inactive;
        $collection = $this->makeCollection($plugins);

        $active = ['plugin_sample' => $plugins['plugin_sample']];
        $inactivePlugins = ['plugin_sample2' => $inactive];

        $this->assertSame($active, $collection->fetch(['component' => 'menu']));
        $this->assertSame(
            $active,
            $collection->fetch(['status' => Plugin::STATUS_ACTIVATED]),
        );
        $this->assertSame(
            $inactivePlugins,
            $collection->fetch(['status' => Plugin::STATUS_DEACTIVATED]),
        );
        $this->assertSame($inactivePlugins, $collection->fetch(['keyword' => 'sample2']));
        $this->assertSame([], $collection->fetch(['keyword' => 'xe']));
        $this->assertSame($active, $collection->fetch(['keyword' => 'sample_author']));
        $this->assertSame([], $collection->fetch([
            'status' => Plugin::STATUS_ACTIVATED,
            'keyword' => 'sample2',
        ]));
    }

    public function test_has_plugin()
    {
        $collection = $this->makeCollection();

        $this->assertTrue($collection->has('plugin_sample'));
        $this->assertTrue($collection->has('plugin_sample2'));
        $this->assertFalse($collection->has('plugin_sample3'));
    }

    public function test_get_plugin()
    {
        $plugins = $this->getPluginInfos();
        $collection = $this->makeCollection($plugins);

        $this->assertSame($plugins['plugin_sample'], $collection->get('plugin_sample'));
        $this->assertSame($plugins['plugin_sample2'], $collection->get('plugin_sample2'));
        $this->assertNull($collection->get('plugin_sample3'));
    }

    public function test_get_plugins()
    {
        $plugins = $this->getPluginInfos();
        $collection = $this->makeCollection($plugins);

        $this->assertSame($plugins, $collection->getList());
        $this->assertSame(
            ['plugin_sample' => $plugins['plugin_sample']],
            $collection->getList('plugin_sample'),
        );
        $this->assertSame(
            $plugins,
            $collection->getList(['plugin_sample', 'plugin_sample2']),
        );
        $this->assertSame(
            ['plugin_sample' => $plugins['plugin_sample']],
            $collection->getList(['plugin_sample', 'plugin_sample3']),
        );
    }

    public function test_iterator()
    {
        $plugins = $this->getPluginInfos();
        $collection = $this->makeCollection($plugins);

        $this->assertSame($plugins, iterator_to_array($collection));
    }

    public function test_count_plugins()
    {
        $collection = $this->makeCollection();

        $this->assertEquals(2, $collection->count());
    }

    private function makeCollection(?array $plugins = null): PluginCollection
    {
        /** @var ConfigManager&MockInterface $configs */
        $configs = Mockery::mock('Xpressengine\Config\ConfigManager');
        $configs->shouldReceive('getVal')->andReturn([]);
        PluginCollection::setConfig($configs);

        return new PluginCollection($plugins ?? $this->getPluginInfos());
    }

    private function getPluginInfos()
    {
        return [
            'plugin_sample' => new PluginEntityStub(
                'plugin_sample',
                __DIR__.'/plugins/plugin_sample/plugin.php',
                'Xpressengine\Tests\Plugin\Sample\PluginSample',
            ),
            'plugin_sample2' => new PluginEntityStub(
                'plugin_sample2',
                __DIR__.'/plugins/plugin_sample2/plugin.php',
                'Xpressengine\Tests\Plugin\Sample\PluginSample2',
            ),
        ];
    }
}

/**
 * Class PluginEntityStub
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginEntityStub
{
    protected $id;

    protected $path;

    protected $class;

    protected $metaData;

    public function __construct($id, $path, $class, $metaData = [])
    {
        $this->id = $id;
        $this->path = $path;
        $this->class = $class;
        $this->metaData = $metaData;
    }

    public static function setCollection($collection)
    {
    }

    public function getId()
    {
        return $this->id;
    }

    public function getDescription()
    {
        return $this->id.'_description';
    }

    public function getKeywords()
    {
        return [$this->id.'_keyword', $this->id.'_keyword2'];
    }

    public function getAuthors()
    {
        return $this->id.'_author';
    }

    public function getStatus()
    {
        return Plugin::STATUS_ACTIVATED;
    }

    public function getTitle()
    {
        return $this->id.'_title';
    }

    public function getComponentList($component)
    {
        return ['foo'];
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'path' => $this->path,
            'class' => $this->class,
            'status' => $this->getStatus(),
            'metaData' => $this->metaData,
        ];
    }

    public function setMetaData($data)
    {
    }
}
