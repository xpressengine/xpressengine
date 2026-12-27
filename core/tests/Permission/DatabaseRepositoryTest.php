<?php

/**
 * Class DatabaseRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Permission;

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\Repositories\DatabaseRepository;

/**
 * Class DatabaseRepositoryTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DatabaseRepositoryTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_finds_permission_by_type_and_name()
    {
        [$conn, $query] = $this->getMocks();

        $conn->shouldReceive('table')->andReturn($query);

        $query->shouldReceive('where')
            ->once()
            ->with('site_key', '=', 'default')
            ->andReturn($query);
        $query->shouldReceive('where')
            ->once()
            ->with('name', '=', 'board.notice')
            ->andReturn($query);
        $query->shouldReceive('first')
            ->once()
            ->withNoArgs()
            ->andReturn((object) [
                'id' => 1,
                'name' => 'board.notice',
                'grants' => '{"access":{"type":"power","value":"guest"},'
                    .'"create":{"type":"power","value":"user"},'
                    .'"read":{"type":"power","value":"guest"},'
                    .'"update":{"type":"group","value":["group_id_1","group_id_2"]},'
                    .'"delete":{"type":"group","value":["group_id_1","group_id_2"]}}',
            ]);

        $instance = new DatabaseRepository($conn);
        $registered = $instance->findByName('default', 'board.notice');

        $this->assertInstanceOf('Xpressengine\Permission\Permission', $registered);

        $this->assertEquals(
            [
                'type' => 'power',
                'value' => 'guest',
            ],
            $registered['access'],
        );

        $this->assertEquals('board.notice', $registered->name);
        $this->assertTrue(isset($registered['create']));

        $keys = '';
        $comma = '';

        foreach ($registered as $key => $value) {
            $keys .= $comma.$key;

            $comma = ',';
        }

        $this->assertEquals('access,create,read,update,delete', $keys);
    }

    public function test_insert_permission()
    {
        [$conn, $query] = $this->getMocks();

        $permission = new Permission([
            'name' => 'board.notice',
            'grants' => '{"access":{"type":"power","value":"guest"},"create":{"type":"power","value":"user"}}',
        ]);

        $conn->shouldReceive('table')->andReturn($query);

        $query->shouldReceive('insertGetId')
            ->once()
            ->with(m::on(function ($array) {
                return $array['name'] === 'board.notice'
                && $array['grants'] === '{"access":{"type":"power","value":"guest"},'
                    .'"create":{"type":"power","value":"user"}}';
            }))
            ->andReturn(1);

        $instance = new DatabaseRepository($conn);
        $registered = $instance->insert($permission);

        $this->assertEquals(1, $registered->id);

        $this->assertEquals(
            [
                'type' => 'power',
                'value' => 'guest',
            ],
            $registered['access'],
        );

        $this->assertEquals('board.notice', $registered->name);
    }

    public function test_update_permission()
    {
        [$conn, $query] = $this->getMocks();

        $permission = new Permission([
            'id' => 1,
            'type' => 'instance',
            'name' => 'board.notice',
            'grants' => '{"access":{"type":"power","value":"guest"},"create":{"type":"power","value":"super"}}',
        ]);

        $permission->setGrant(new Grant([
            'access' => [
                'type' => 'power',
                'value' => 'guest',
            ],
            'create' => [
                'type' => 'power',
                'value' => 'user',
            ],
        ]));

        $conn->shouldReceive('table')->andReturn($query);

        $query->shouldReceive('where')
            ->once()
            ->with('id', '=', 1)
            ->andReturn($query);

        $query->shouldReceive('update')
            ->once()
            ->with(m::on(function ($array) {
                return $array['grants'] === '{"access":{"type":"power","value":"guest"},'
                    .'"create":{"type":"power","value":"user"}}';
            }))
            ->andReturnNull();

        $instance = new DatabaseRepository($conn);
        $registered = $instance->update($permission);

        $this->assertEquals(1, $registered->id);

        $this->assertEquals(
            [
                'type' => 'power',
                'value' => 'user',
            ],
            $registered['create'],
        );

        $this->assertEquals('board.notice', $registered->name);
        $this->assertEquals('instance', $registered->type);
    }

    public function test_delete_permission()
    {
        [$conn, $query] = $this->getMocks();

        $permission = new Permission(['id' => 1]);

        $conn->shouldReceive('table')->andReturn($query);

        $query->shouldReceive('where')
            ->once()
            ->with('id', '=', 1)
            ->andReturn($query);
        $query->shouldReceive('delete')
            ->once()
            ->withNoArgs()
            ->andReturn(1);

        $instance = new DatabaseRepository($conn);

        $this->assertSame(1, $instance->delete($permission));
    }

    public function test_fetch_ancestor()
    {
        [$conn, $query] = $this->getMocks();

        $conn->shouldReceive('table')->andReturn($query);

        $query->shouldReceive('where')
            ->once()
            ->with('site_key', '=', 'default')
            ->andReturn($query);
        $query->shouldReceive('whereIn')
            ->once()
            ->with('name', ['board', 'board.notice'])
            ->andReturn($query);
        $query->shouldReceive('get')
            ->once()
            ->withNoArgs()
            ->andReturn(collect([
                (object) [
                    'id' => 1,
                    'type' => 'instance',
                    'name' => 'board',
                    'grants' => '{"access":{"type":"power","value":"guest"},"create":{"type":"power","value":"user"}}',
                ],
                (object) [
                    'id' => 2,
                    'type' => 'instance',
                    'name' => 'board.notice',
                    'grants' => '{"access":{"type":"power","value":"guest"},"create":{"type":"power","value":"super"}}',
                ],
            ]));

        $instance = new DatabaseRepository($conn);
        $registereds = $instance->fetchAncestor('default', 'board.notice.b1');

        $this->assertEquals(2, count($registereds));

        $this->assertEquals(
            [
                'type' => 'power',
                'value' => 'user',
            ],
            $registereds[0]['create'],
        );

        $this->assertEquals('board', $registereds[0]->name);

        $this->assertEquals(
            [
                'type' => 'power',
                'value' => 'super',
            ],
            $registereds[1]['create'],
        );

        $this->assertEquals('board.notice', $registereds[1]->name);
    }

    public function test_foster()
    {
        [$conn, $query] = $this->getMocks();

        $instance = new DatabaseRepository($conn);

        $permission = new Permission([
            'site_key' => 'default',
            'name' => 'prev.from',
        ]);

        $conn->shouldReceive('table')->andReturn($query);

        $query->shouldReceive('where')
            ->twice()
            ->with('site_key', '=', 'default')
            ->andReturnSelf();
        $query->shouldReceive('where')
            ->twice()
            ->with(m::on(function ($closure) use ($query) {
                $query->shouldReceive('where')
                    ->once()
                    ->with('name', '=', 'prev.from')
                    ->andReturnSelf();
                $query->shouldReceive('orWhere')
                    ->once()
                    ->with('name', 'like', 'prev.from.%')
                    ->andReturnSelf();

                call_user_func($closure, $query);

                return true;
            }))
            ->andReturnSelf();

        $conn->shouldReceive('raw')
            ->once()
            ->with("substr(`name`, length('prev') + 2)")
            ->andReturn('newName');

        $query->shouldReceive('update')->once();

        $instance->foster($permission, null);

        $conn->shouldReceive('raw')
            ->once()
            ->with("concat('valid.to', substr(`name`, length('prev') + 1))")
            ->andReturn('newName');

        $query->shouldReceive('update')->once();

        $instance->foster($permission, 'valid.to');

        $this->addToAssertionCount(1);
    }

    public function test_affiliate()
    {
        [$conn, $query] = $this->getMocks();

        $instance = new DatabaseRepository($conn);

        $permission = new Permission([
            'site_key' => 'default',
            'name' => 'prev.from',
        ]);

        $conn->shouldReceive('table')->andReturn($query);

        $query->shouldReceive('where')
            ->once()
            ->with('site_key', '=', 'default')
            ->andReturnSelf();
        $query->shouldReceive('where')
            ->once()
            ->with(m::on(function ($closure) use ($query) {
                $query->shouldReceive('where')
                    ->once()
                    ->with('name', '=', 'prev.from')
                    ->andReturnSelf();
                $query->shouldReceive('orWhere')
                    ->once()
                    ->with('name', 'like', 'prev.from.%')
                    ->andReturnSelf();

                call_user_func($closure, $query);

                return true;
            }))
            ->andReturnSelf();

        $conn->shouldReceive('raw')
            ->once()
            ->with("concat('valid.to', '.', `name`)")
            ->andReturn('newName');

        $query->shouldReceive('update')->once();

        $instance->affiliate($permission, 'valid.to');

        $this->addToAssertionCount(1);
    }

    public function test_hierarchy_move_escapes_sql_string_literals(): void
    {
        [$conn, $query] = $this->getMocks();

        $instance = new DatabaseRepository($conn);

        $permission = new Permission([
            'site_key' => 'default',
            'name' => "prev'parent.from",
        ]);

        $conn->shouldReceive('table')->andReturn($query);

        $query->shouldReceive('where')
            ->once()
            ->with('site_key', '=', 'default')
            ->andReturnSelf();
        $query->shouldReceive('where')
            ->once()
            ->with(m::on(function ($closure) use ($query) {
                $query->shouldReceive('where')
                    ->once()
                    ->with('name', '=', "prev'parent.from")
                    ->andReturnSelf();
                $query->shouldReceive('orWhere')
                    ->once()
                    ->with('name', 'like', "prev'parent.from.%")
                    ->andReturnSelf();

                call_user_func($closure, $query);

                return true;
            }))
            ->andReturnSelf();

        $conn->shouldReceive('raw')
            ->once()
            ->with(
                "concat('target''parent', substr(`name`, length('prev''parent') + 1))",
            )
            ->andReturn('newName');

        $query->shouldReceive('update')->once();

        $instance->foster($permission, "target'parent");

        $this->addToAssertionCount(1);
    }

    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Database\VirtualConnectionInterface'),
            m::mock('Xpressengine\Database\DynamicQuery'),
        ];
    }
}
