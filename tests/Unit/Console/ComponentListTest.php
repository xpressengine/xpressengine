<?php

/**
 * Class ComponentListTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit\Console;

use App\Console\Commands\Component\ComponentRegistryReader;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;
use Xpressengine\Plugin\PluginCollection;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Register\Container;

/**
 * Class ComponentListTest
 *
 * @category    Unit
 * @package     Tests\Unit\Console
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ComponentListTest extends TestCase
{
    public function test_plugin_json_orders_metadata_by_id(): void
    {
        /** @var PluginCollection&MockInterface $collection */
        $collection = Mockery::mock(PluginCollection::class);

        $collection->shouldReceive('getList')->andReturn([
            'z_plugin' => new PluginEntity(
                'z_plugin',
                '/unused/z/plugin.php',
                'Example\\ZPlugin',
                [
                    'extra' => [
                        'xpressengine' => [
                            'title' => '마지막 플러그인',
                        ],
                    ],
                    'version' => '2.0.0',
                ],
            ),
            'a_plugin' => new PluginEntity(
                'a_plugin',
                '/unused/a/plugin.php',
                'Example\\APlugin',
                [
                    'extra' => [
                        'xpressengine' => [
                            'title' => '첫 플러그인',
                        ],
                    ],
                    'version' => '1.0.0',
                ],
            ),
        ]);

        /** @var PluginHandler&MockInterface $handler */
        $handler = Mockery::mock(PluginHandler::class);
        $handler->shouldReceive('getPlugins')->andReturn($collection);

        $this->app->instance(PluginHandler::class, $handler);

        $this->assertSame(0, Artisan::call('plugin:list', ['--json' => true]));

        $rows = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(
            [
                [
                    'id' => 'a_plugin',
                    'status' => PluginHandler::STATUS_DEACTIVATED,
                    'title' => '첫 플러그인',
                    'version' => '1.0.0',
                    'class' => 'Example\\APlugin',
                ],
                [
                    'id' => 'z_plugin',
                    'status' => PluginHandler::STATUS_DEACTIVATED,
                    'title' => '마지막 플러그인',
                    'version' => '2.0.0',
                    'class' => 'Example\\ZPlugin',
                ],
            ],
            $rows,
        );
    }

    public function test_aliases_preserve_unique_groups(): void
    {
        $register = new Container();
        $reader = new ComponentRegistryReader($register);

        $this->assertTrue($reader->supportsType('fieldType'));
        $this->assertTrue($reader->supportsType('FieldType'));
        $this->assertFalse($reader->supportsType('unknown'));

        $id = ListedField::getId();
        $register->set($id, ListedField::class);
        $register->set('fieldType.fixture', ListedField::class);
        $this->app->instance(Container::class, $register);

        $this->assertSame(0, Artisan::call('component:field-type:list', ['--json' => true]));

        $rows = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(
            [
                [
                    'type' => 'FieldType',
                    'plugin' => 'fixture',
                    'id' => $id,
                    'name' => 'Text field',
                    'description' => 'Fixture field',
                    'class' => ListedField::class,
                ],
            ],
            $rows,
        );

        $this->assertSame(0, Artisan::call(
            'component:list',
            [
                'type' => 'FieldType',
                '--json' => true,
            ],
        ));

        $this->assertSame(
            $rows,
            json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR),
        );

        $this->assertSame(0, Artisan::call(
            'component:list',
            [
                'type' => 'unknown',
                '--json' => true,
            ],
        ));

        $this->assertSame([], json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR));
    }
}
