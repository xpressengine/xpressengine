<?php

/**
 * Class ConfigManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Config;

use Exception;
use Illuminate\Validation\Validator;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\ConfigRepository;

/**
 * Class ConfigManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ConfigManagerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_add_creates_config(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board';

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board')
            ->andReturnNull();
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board')
            ->andReturn([]);
        $repo->shouldReceive('save')
            ->once()
            ->withAnyArgs()
            ->andReturn($mockConfig);

        $instance = new ConfigManager($repo);

        $config = $instance->add('board', [
            'commentable' => false,
            'downloadable' => true,
        ], 'default');

        $this->assertInstanceOf('Xpressengine\Config\ConfigEntity', $config);
    }

    public function test_add_rejects_duplicate_config(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);

        $instance = new ConfigManager($repo);

        try {
            $instance->add('board.notice', [
                'commentable' => false,
                'downloadable' => true,
            ], 'default');

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf('Xpressengine\Config\Exceptions\DuplicateException', $e);
        }
    }

    public function test_get_val_returns_default_when_missing(): void
    {
        [$repo] = $this->getMocks();

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturnNull();
        $instance = new ConfigManager($repo);

        $val = $instance->getVal('board.notice.listCount', 10, false, 'default');

        $this->assertEquals(10, $val);
    }

    public function test_get_val_returns_value_when_exists(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->name = 'board.notice';
        $mockConfig->shouldReceive('get')
            ->with('listCount', null)
            ->andReturn(10);

        /** @var ConfigEntity&MockInterface $ancestor */
        $ancestor = m::mock('Xpressengine\Config\ConfigEntity');
        $ancestor->name = 'board';

        $mockConfig->shouldReceive('setParent')
            ->once()
            ->with($ancestor)
            ->andReturnNull();

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([$ancestor]);

        $instance = new ConfigManager($repo);

        $val = $instance->getVal('board.notice.listCount', null, false, 'default');

        $this->assertEquals(10, $val);
    }

    public function test_get_pure_val_returns_pure_value(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->name = 'board.notice';
        $mockConfig->shouldReceive('getPure')
            ->with('listCount', null)
            ->andReturn(0);

        /** @var ConfigEntity&MockInterface $ancestor */
        $ancestor = m::mock('Xpressengine\Config\ConfigEntity');
        $ancestor->name = 'board';

        $mockConfig->shouldReceive('setParent')
            ->once()
            ->with($ancestor)
            ->andReturnNull();

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([$ancestor]);

        $instance = new ConfigManager($repo);

        $val = $instance->getPureVal('board.notice.listCount', null, 'default');

        $this->assertEquals(0, $val);
    }

    public function test_get_returns_entity(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->name = 'board.notice';

        /** @var ConfigEntity&MockInterface $ancestor */
        $ancestor = m::mock('Xpressengine\Config\ConfigEntity');
        $ancestor->name = 'board';

        $mockConfig->shouldReceive('setParent')
            ->once()
            ->with($ancestor)
            ->andReturnNull();

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([$ancestor]);

        $instance = new ConfigManager($repo);
        $config = $instance->get('board.notice', false, 'default');

        $this->assertInstanceOf('Xpressengine\Config\ConfigEntity', $config);
    }

    public function test_get_or_new_creates_missing_entity(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $ancestor */
        $ancestor = m::mock('Xpressengine\Config\ConfigEntity');
        $ancestor->name = 'board';

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturnNull();
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([$ancestor]);

        $instance = new ConfigManager($repo);
        $config = $instance->getOrNew('board.notice', 'default');

        $this->assertInstanceOf('Xpressengine\Config\ConfigEntity', $config);
        $this->assertEquals('board.notice', $config->name);
    }

    public function test_set_val_rejects_invalid_key(): void
    {
        [$repo] = $this->getMocks();

        $instance = new ConfigManager($repo);

        try {
            $instance->setVal('listCount', 20, false, null, 'default');

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Config\Exceptions\InvalidArgumentException',
                $e,
            );
        }
    }

    public function test_set_config(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->name = 'board.notice';
        $mockConfig->shouldReceive('set')
            ->with('listCount', 20)
            ->andReturnNull();

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([]);
        $repo->shouldReceive('save')
            ->once()
            ->with($mockConfig)
            ->andReturn($mockConfig);

        $instance = new ConfigManager($repo);

        $instance->setVal('board.notice.listCount', 20, false, null, 'default');
    }

    public function test_set_val_creates_missing_config(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board';

        $repo->shouldReceive('find')
            ->twice()
            ->with('default', 'board')
            ->andReturnNull();

        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board')
            ->andReturn([]);
        $repo->shouldReceive('save')
            ->once()
            ->withAnyArgs()
            ->andReturn($mockConfig);

        $instance = new ConfigManager($repo);

        $instance->setVal('board.manage', 'me', false, null, 'default');
    }

    public function test_set_to_desc(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->name = 'board.notice';
        $mockConfig->shouldReceive('set')
            ->with('listCount', 20)
            ->andReturnNull();
        $mockConfig->shouldReceive('getPure')
            ->with('listCount')
            ->andReturn(20);

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([]);
        $repo->shouldReceive('save')
            ->once()
            ->with($mockConfig)
            ->andReturn($mockConfig);

        /** @var ConfigEntity&MockInterface $mockDesc1 */
        $mockDesc1 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockDesc1->shouldReceive('set')
            ->with('listCount', 20)
            ->andReturnNull();

        /** @var ConfigEntity&MockInterface $mockDesc2 */
        $mockDesc2 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockDesc2->shouldReceive('set')
            ->with('listCount', 20)
            ->andReturnNull();

        /** @var ConfigEntity&MockInterface $mockDesc3 */
        $mockDesc3 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockDesc3->shouldReceive('set')
            ->with('listCount', 20)
            ->andReturnNull();

        $repo->shouldReceive('fetchDescendant')
            ->with('default', 'board.notice')
            ->andReturn(
                [
                    $mockDesc1,
                    $mockDesc2,
                    $mockDesc3,
                ],
            );

        $repo->shouldReceive('save')
            ->once()
            ->with($mockDesc1)
            ->andReturnNull();
        $repo->shouldReceive('save')
            ->once()
            ->with($mockDesc2)
            ->andReturnNull();
        $repo->shouldReceive('save')
            ->once()
            ->with($mockDesc3)
            ->andReturnNull();

        $instance = new ConfigManager($repo);

        $instance->setVal('board.notice.listCount', 20, true, null, 'default');
    }

    public function test_set_updates_values()
    {
        [$repo] = $this->getMocks();

        $func = function () {
            return 'called';
        };

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->name = 'board.notice';
        $mockConfig->shouldReceive('set')
            ->once()
            ->with('listCount', 20)
            ->andReturnNull();
        $mockConfig->shouldReceive('get')
            ->once()
            ->with('listCount')
            ->andReturn(20);
        $mockConfig->shouldReceive('set')
            ->once()
            ->with('downloadable', true)
            ->andReturnNull();
        $mockConfig->shouldReceive('get')
            ->once()
            ->with('downloadable')
            ->andReturn(true);
        $mockConfig->shouldReceive('set')
            ->once()
            ->with('callable', $func)
            ->andReturnNull();
        $mockConfig->shouldReceive('get')
            ->once()
            ->with('callable')
            ->andReturn($func());

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([]);
        $repo->shouldReceive('save')
            ->once()
            ->with($mockConfig)
            ->andReturn($mockConfig);

        $instance = new ConfigManager($repo);

        $config = $instance->set(
            'board.notice',
            [
                'listCount' => 20,
                'downloadable' => true,
                'callable' => $func,
            ],
            false,
            null,
            'default',
        );

        $this->assertEquals(20, $config->get('listCount'));
        $this->assertEquals(true, $config->get('downloadable'));
        $this->assertEquals('called', $config->get('callable'));
    }

    public function test_set_creates_missing_config(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board';
        $mockConfig->shouldReceive('get')
            ->once()
            ->with('listCount')
            ->andReturn(20);
        $mockConfig->shouldReceive('get')
            ->once()
            ->with('downloadable')
            ->andReturn(true);

        $repo->shouldReceive('find')
            ->twice()
            ->with('default', 'board')
            ->andReturnNull();
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board')
            ->andReturn([]);
        $repo->shouldReceive('save')
            ->once()
            ->withAnyArgs()
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchDescendant')
            ->with('default', 'board')
            ->andReturn([]);

        $instance = new ConfigManager($repo);

        $config = $instance->set('board', [
            'listCount' => 20,
            'downloadable' => true,
        ], true, null, 'default');

        $this->assertEquals(20, $config->get('listCount'));
        $this->assertEquals(true, $config->get('downloadable'));
    }

    public function test_put_rejects_missing_config(): void
    {
        [$repo] = $this->getMocks();

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturnNull();

        $instance = new ConfigManager($repo);

        try {
            $instance->put('board.notice', [
                'listCount' => 20,
                'downloadable' => true,
            ], false, null, 'default');

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf('Xpressengine\Config\Exceptions\NotExistsException', $e);
        }
    }

    public function test_put_replaces_values(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->name = 'board.notice';
        $mockConfig->shouldReceive('set')
            ->once()
            ->with('listCount', 20)
            ->andSet('listCount', 20);
        $mockConfig->shouldReceive('set')
            ->once()
            ->with('downloadable', true)
            ->andSet('downloadable', true);
        $mockConfig->shouldReceive('clear')->andReturnNull();

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([]);
        $repo->shouldReceive('save')
            ->once()
            ->with($mockConfig)
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchDescendant')
            ->with('default', 'board.notice')
            ->andReturn([]);

        $instance = new ConfigManager($repo);

        $config = $instance->put('board.notice', [
            'listCount' => 20,
            'downloadable' => true,
        ], true, null, 'default');

        $this->assertEquals(20, $config->listCount);
        $this->assertEquals(true, $config->downloadable);
    }

    public function test_modify_config(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board.notice';

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([]);
        $repo->shouldReceive('save')
            ->once()
            ->with($mockConfig)
            ->andReturn($mockConfig);

        $instance = new ConfigManager($repo);

        $config = $instance->modify($mockConfig);

        $this->assertInstanceOf('Xpressengine\Config\ConfigEntity', $config);
    }

    public function test_modify_rejects_missing_config(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board.notice';

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturnNull();

        $instance = new ConfigManager($repo);

        try {
            $instance->modify($mockConfig);

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf('Xpressengine\Config\Exceptions\NotExistsException', $e);
        }
    }

    public function test_convey_clears_descendants_without_selected_keys()
    {
        [$repo] = $this->getMocks();

        $instance = new ConfigManager($repo);

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board.notice';

        /** @var ConfigEntity&MockInterface $mockDesc1 */
        $mockDesc1 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockDesc1->shouldReceive('clear')->once();

        /** @var ConfigEntity&MockInterface $mockDesc2 */
        $mockDesc2 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockDesc2->shouldReceive('clear')->once();

        $repo->shouldReceive('fetchDescendant')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn(
                [
                    $mockDesc1,
                    $mockDesc2,
                ],
            );
        $repo->shouldReceive('save')->twice();

        $this->invokeMethod($instance, 'convey', [
            $mockConfig,
            function () {
                return true;
            },
            null,
        ]);
    }

    public function test_convey_updates_only_explicitly_selected_descendants(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $parent */
        $parent = m::mock('Xpressengine\Config\ConfigEntity');
        $parent->site_key = 'default';
        $parent->name = 'board';
        $parent->shouldReceive('getPure')
            ->with('limit')
            ->once()
            ->andReturn(0);
        $parent->shouldReceive('getPure')
            ->with('callback')
            ->once()
            ->andReturn(static fn () => 'dynamic');

        /** @var ConfigEntity&MockInterface $selected */
        $selected = m::mock('Xpressengine\Config\ConfigEntity');
        $selected->shouldReceive('set')->once()->with('limit', 0);

        /** @var ConfigEntity&MockInterface $excluded */
        $excluded = m::mock('Xpressengine\Config\ConfigEntity');

        $repo->shouldReceive('fetchDescendant')
            ->with('default', 'board')
            ->andReturn([
                $excluded,
                $selected,
            ]);
        $repo->shouldReceive('save')->once()->with($selected);

        $manager = new ConfigManager($repo);
        $this->invokeMethod($manager, 'convey', [
            $parent,
            static fn ($child) => $child === $selected ? true : 1,
            [
                'limit',
                'callback',
            ],
        ]);
    }

    public function test_remove_config(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board.notice';

        $repo->shouldReceive('remove')
            ->once()
            ->with('default', 'board.notice')
            ->andReturnNull();

        $instance = new ConfigManager($repo);

        $instance->remove($mockConfig);
    }

    public function test_remove_by_name(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->name = 'board.notice';

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([]);
        $repo->shouldReceive('remove')
            ->once()
            ->with('default', 'board.notice')
            ->andReturnNull();

        $instance = new ConfigManager($repo);

        $instance->removeByName('board.notice', 'default');
    }

    public function test_children_returns_adjacency_configs(): void
    {
        [$repo] = $this->getMocks();

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board.notice';
        $mockConfig->shouldReceive('getDepth')->andReturn(2);

        /** @var ConfigEntity&MockInterface $mockBD1 */
        $mockBD1 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockBD1->name = 'board.notice.bd1';
        $mockBD1->shouldReceive('getDepth')->andReturn(3);

        /** @var ConfigEntity&MockInterface $mockBD2 */
        $mockBD2 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockBD2->name = 'board.notice.bd2';
        $mockBD2->shouldReceive('getDepth')->andReturn(3);

        /** @var ConfigEntity&MockInterface $mockBD3 */
        $mockBD3 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockBD3->name = 'board.notice.bd1.sub1';
        $mockBD3->shouldReceive('getDepth')->andReturn(4);

        $repo->shouldReceive('fetchDescendant')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn(
                [
                    $mockBD1,
                    $mockBD2,
                    $mockBD3,
                ],
            );
        $repo->shouldReceive('fetchAncestor')->andReturn([]);

        $instance = new ConfigManager($repo);

        $children = $instance->children($mockConfig);

        $this->assertEquals(2, count($children));

        $this->assertEquals('board.notice.bd1', $children[0]->name);
        $this->assertEquals('board.notice.bd2', $children[1]->name);
    }

    public function test_validating_rejects_invalid_config(): void
    {
        [$repo] = $this->getMocks();

        $instance = new ConfigManager($repo);

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        /** @var Validator&MockInterface $mockValidator */
        $mockValidator = m::mock('Illuminate\Validation\Validator');
        $mockValidator->shouldReceive('fails')->andReturn(true);
        $mockValidator->shouldReceive('messages')->andReturnSelf();
        $mockValidator->shouldReceive('first')->andReturn('Exception!!');

        //        $validator->shouldReceive('validate')->once()->with($mockConfig)->andReturn($mockValidator);

        try {
            $this->invokeMethod($instance, 'validating', [$mockConfig]);

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf('Xpressengine\Config\Exceptions\ValidationException', $e);
        }
    }

    public function test_sort_configs(): void
    {
        [$repo] = $this->getMocks();

        $instance = new ConfigManager($repo);

        /** @var ConfigEntity&MockInterface $mockConfig1 */
        $mockConfig1 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig1->shouldReceive('getDepth')->andReturn(2);

        /** @var ConfigEntity&MockInterface $mockConfig2 */
        $mockConfig2 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig2->shouldReceive('getDepth')->andReturn(0);

        /** @var ConfigEntity&MockInterface $mockConfig3 */
        $mockConfig3 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig3->shouldReceive('getDepth')->andReturn(1);

        // asc
        $configs = $this->invokeMethod($instance, 'sort', [
            [
                $mockConfig1,
                $mockConfig2,
                $mockConfig3,
            ],
        ]);

        $this->assertEquals(0, current($configs)->getDepth());
        $this->assertEquals(1, next($configs)->getDepth());
        $this->assertEquals(2, next($configs)->getDepth());

        // desc
        $configs = $this->invokeMethod($instance, 'sort', [
            [
                $mockConfig1,
                $mockConfig2,
                $mockConfig3,
            ],
            'desc',
        ]);

        $this->assertEquals(2, current($configs)->getDepth());
        $this->assertEquals(1, next($configs)->getDepth());
        $this->assertEquals(0, next($configs)->getDepth());
    }

    public function test_move_rejects_unknown_destination(): void
    {
        [$repo] = $this->getMocks();

        $instance = new ConfigManager($repo);

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->site_key = 'default';

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'invalid.to')
            ->andReturnNull();

        try {
            $instance->move($mockConfig, 'invalid.to');

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Config\Exceptions\InvalidArgumentException',
                $e,
            );
        }
    }

    public function test_move_rejects_parentless_child(): void
    {
        [$repo] = $this->getMocks();

        $instance = new ConfigManager($repo);

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->shouldReceive('getParent')->andReturnNull();
        $mockConfig->shouldReceive('getDepth')->andReturn(2);

        try {
            $instance->move($mockConfig);

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf('Xpressengine\Config\Exceptions\NoParentException', $e);
        }
    }

    public function test_move_from_top_to_another_child(): void
    {
        [$repo] = $this->getMocks();

        $instance = new ConfigManager($repo);

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->shouldReceive('getParent')->andReturnNull();
        $mockConfig->shouldReceive('getDepth')->andReturn(1);
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board.notice';
        $mockConfig->shouldReceive('get')
            ->with('listCount', null)
            ->andReturn(10);

        /** @var ConfigEntity&MockInterface $mockToConfig */
        $mockToConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockToConfig->name = 'board';

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board')
            ->andReturn($mockToConfig);
        $repo->shouldReceive('affiliate')
            ->once()
            ->with($mockConfig, 'board');

        $mockConfig->shouldReceive('setParent')
            ->once()
            ->with($mockToConfig)
            ->andReturnNull();

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'board.notice')
            ->andReturn([$mockToConfig]);

        $instance->move($mockConfig, 'board');
    }

    public function test_move_from_child_to_top(): void
    {
        [$repo] = $this->getMocks();

        $instance = new ConfigManager($repo);

        /** @var ConfigEntity&MockInterface $mockParent */
        $mockParent = m::mock('Xpressengine\Config\ConfigEntity');

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->shouldReceive('getParent')->andReturn($mockParent);
        $mockConfig->shouldReceive('getDepth')->andReturn(2);
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board.notice';

        $repo->shouldReceive('foster')->once()->with($mockConfig, null);

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'notice')
            ->andReturn([]);

        $instance->move($mockConfig);
    }

    public function test_move_from_child_to_another_child(): void
    {
        [$repo] = $this->getMocks();

        $instance = new ConfigManager($repo);

        /** @var ConfigEntity&MockInterface $mockParent */
        $mockParent = m::mock('Xpressengine\Config\ConfigEntity');

        /** @var ConfigEntity&MockInterface $mockConfig */
        $mockConfig = m::mock('Xpressengine\Config\ConfigEntity');
        $mockConfig->shouldReceive('getParent')->andReturn($mockParent);
        $mockConfig->shouldReceive('getDepth')->andReturn(2);
        $mockConfig->site_key = 'default';
        $mockConfig->name = 'board.notice';

        /** @var ConfigEntity&MockInterface $mockToConfig */
        $mockToConfig = m::mock('Xpressengine\Config\ConfigEntity');

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'valid.to')
            ->andReturn($mockToConfig);
        $repo->shouldReceive('foster')
            ->once()
            ->with($mockConfig, 'valid.to');

        $mockConfig->shouldReceive('setParent')
            ->once()
            ->with($mockToConfig)
            ->andReturnNull();

        $repo->shouldReceive('find')
            ->once()
            ->with('default', 'valid.to.notice')
            ->andReturn($mockConfig);
        $repo->shouldReceive('fetchAncestor')
            ->with('default', 'valid.to.notice')
            ->andReturn([$mockToConfig]);

        $instance->move($mockConfig, 'valid.to');
    }

    /**
     * @return array{
     *     ConfigRepository&MockInterface
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Config\ConfigRepository'),
        ];
    }

    /**
     * @param object $object
     * @param string $methodName
     */
    private function invokeMethod(&$object, $methodName, array $parameters = [])
    {
        $reflection = new ReflectionClass(get_class($object));
        $method = $reflection->getMethod($methodName);

        return $method->invokeArgs($object, $parameters);
    }
}
