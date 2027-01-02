<?php

/**
 * Class CounterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Counter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Counter;

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as M;
use Mockery\Mock;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Counter\Counter;
use Xpressengine\Counter\Exceptions\GuestNotSupportException;
use Xpressengine\Counter\Exceptions\InvalidOptionException;
use Xpressengine\Counter\Factory;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\User\UserInterface;

/**
 * Class CounterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Counter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CounterTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private $request;

    public function test_guest_replacement_only_changes_the_current_ip(): void
    {
        $counter = $this->getCounter('test');
        $counter->setGuest();
        $logs = [
            '127.0.0.2' => (object) ['point' => 4],
            '127.0.0.1' => (object) ['point' => 2],
        ];
        $query = $this->getCounterLogModel();
        $counter->shouldReceive('newModel')->andReturn($query);
        $conditions = [];
        $query->shouldReceive('where')->andReturnUsing(function ($key, $value) use ($query, &$conditions) {
            $conditions[$key] = $value;

            return $query;
        });
        $query->shouldReceive('first')->andReturnUsing(function () use (&$conditions, $logs) {
            self::assertSame('', $conditions['user_id']);
            $log = $logs[$conditions['ipaddress']];
            $model = $this->getCounterLogModel();
            $model->shouldReceive('save')->andReturnUsing(function () use ($model, $log) {
                $log->point = $model->point;
            });

            return $model;
        });

        $counter->putPoint('target', null, '', 9);
        self::assertSame(4, $logs['127.0.0.2']->point);
        self::assertSame(9, $logs['127.0.0.1']->point);
    }

    /**
     * set up
     *
     * @return void
     */
    public function setUp(): void
    {
        $request = M::mock('\Xpressengine\Http\Request');

        $request->shouldReceive('ip')->andReturn('127.0.0.1');

        $this->request = $request;
    }

    /**
     * test Factory make
     */
    public function test_make_counter(): void
    {
        /** @var InterceptionHandler&MockInterface $interception */
        $interception = M::mock(InterceptionHandler::class);
        $interception->shouldReceive('proxy')->andReturn(Counter::class);

        $factory = new Factory($interception);
        $counter = $factory->make($this->request, 'test');

        $this->assertInstanceOf('Xpressengine\Counter\Counter', $counter);
        $this->assertEquals('test', $counter->getName());
        $this->assertEquals(0, count($counter->getOptions()));
    }

    /**
     * test Counter add
     */
    public function test_add_counter(): void
    {
        $counter = $this->getCounter('test');

        $counterLogModel = $this->getCounterLogModel();
        $counterLogModel->shouldReceive('save');
        $counter->shouldReceive('newModel')->andReturn($counterLogModel);

        $targetId = 'targetId';
        $user = $this->getUser();
        $user->shouldReceive('getId')->andReturn('userId');

        $counter->add($targetId, $user);

        $this->assertSame('test', $counterLogModel->counter_name);
        $this->assertSame('', $counterLogModel->counter_option);
        $this->assertSame($targetId, $counterLogModel->target_id);
        $this->assertSame('userId', $counterLogModel->user_id);
        $this->assertSame(1, $counterLogModel->point);
        $this->assertSame('127.0.0.1', $counterLogModel->ipaddress);

        $counter->setGuest(true);

        $guest = $this->getGuest();
        $guest->shouldReceive('getId')->andReturn('');
        $counter->add($targetId, $guest);

        $this->assertSame('', $counterLogModel->user_id);
        $this->assertSame($targetId, $counterLogModel->target_id);
        $this->assertSame('127.0.0.1', $counterLogModel->ipaddress);
    }

    /**
     * counter 가 guest 에 대한 처리를 지원하지 않을 때
     */
    public function test_add_rejects_guests(): void
    {
        $this->expectException(GuestNotSupportException::class);

        $counter = $this->getCounter('test');

        $counterLogModel = $this->getCounterLogModel();
        $counterLogModel->shouldReceive('save');
        $counter->shouldReceive('newModel')->andReturn($counterLogModel);

        $targetId = 'targetId';
        $guest = $this->getGuest();
        $guest->shouldReceive('getId')->andReturn('');
        $counter->add($targetId, $guest);
    }

    /**
     * counter 가 지원하지 않는 option 을 사하여 등록할 때
     */
    public function test_add_rejects_unconfigured_option(): void
    {
        $this->expectException(InvalidOptionException::class);

        $counter = $this->getCounter('test');

        $targetId = 'targetId';
        $user = $this->getUser();
        $user->shouldReceive('getId')->andReturn('userId');

        $counter->add($targetId, $user, 'option');
    }

    /**
     * counter options 를 잡고 있고, 지원하지 않는 option 을 사하여 등록할 때
     */
    public function test_add_rejects_unlisted_option(): void
    {
        $this->expectException(InvalidOptionException::class);

        $counter = $this->getCounter(
            'test',
            [
                'options1',
                'option2',
            ],
        );

        $targetId = 'targetId';
        $user = $this->getUser();
        $user->shouldReceive('getId')->andReturn('userId');

        $counter->add($targetId, $user, 'option');
    }

    /**
     * test get
     */
    public function test_get_counter(): void
    {
        $counter = $this->getCounter('test');
        $targetId = 'targetId';
        $userId = 'userId';

        $counterLogModel = $this->getCounterLogModel();
        $counterLogModel->shouldReceive('first')
            ->andReturn($counterLogModel);
        $counterLogModel->shouldReceive('where')
            ->andReturn($counterLogModel);
        $counter->shouldReceive('newModel')->andReturn($counterLogModel);

        $user = $this->getUser();
        $user->shouldReceive('getId')->andReturn($userId);

        $result = $counter->get($targetId, $user);

        $this->assertInstanceOf('Xpressengine\Counter\Models\CounterLog', $result);

        $counter->setGuest(true);

        $guest = $this->getGuest();
        $guest->shouldReceive('getId')->andReturn('');

        $result = $counter->get($targetId, $guest);

        $this->assertInstanceOf('Xpressengine\Counter\Models\CounterLog', $result);

        $result = $counter->get($targetId);

        $this->assertInstanceOf('Xpressengine\Counter\Models\CounterLog', $result);
    }

    /**
     * test get by name
     */
    public function test_get_by_name(): void
    {
        $counter = $this->getCounter('test');
        $targetId = 'targetId';
        $userId = 'userId';

        $counterLogModel = $this->getCounterLogModel();
        $counterLogModel->shouldReceive('first')
            ->andReturn($counterLogModel);
        $counterLogModel->shouldReceive('where')->andReturnSelf();
        $counter->shouldReceive('newModel')->andReturn($counterLogModel);

        $user = $this->getUser();
        $user->shouldReceive('getId')->andReturn($userId);

        $result = $counter->getByName($targetId, $user);

        $this->assertInstanceOf('Xpressengine\Counter\Models\CounterLog', $result);

        $counter->setGuest(true);

        $guest = $this->getGuest();
        $guest->shouldReceive('getId')->andReturn('');

        $result = $counter->getByName($targetId, $guest);

        $this->assertInstanceOf('Xpressengine\Counter\Models\CounterLog', $result);

        $result = $counter->getByName($targetId);

        $this->assertInstanceOf('Xpressengine\Counter\Models\CounterLog', $result);
    }

    /**
     * test has log
     */
    public function test_has_counter(): void
    {
        $counter = $this->getCounter('test');
        $targetId = 'targetId';
        $userId = 'userId';

        $counterLogModel = $this->getCounterLogModel();
        $counterLogModel->shouldReceive('first')
            ->andReturn($counterLogModel);
        $counterLogModel->shouldReceive('where')->andReturnSelf();
        $counter->shouldReceive('newModel')->andReturn($counterLogModel);

        $user = $this->getUser();
        $user->shouldReceive('getId')->andReturn($userId);

        $result = $counter->has($targetId, $user);

        $this->assertTrue($result);

        $result = $counter->hasByName($targetId, $user);

        $this->assertTrue($result);
    }

    /**
     * test remove
     */
    public function test_remove_counter(): void
    {
        $counterName = 'test';
        $counter = $this->getCounter($counterName);
        $targetId = 'targetId';
        $userId = 'userId';

        $counterLogModel = $this->getCounterLogModel();
        $where = [];
        $deletions = [];

        $counterLogModel->shouldReceive('where')
            ->andReturnUsing(function ($column, $value) use ($counterLogModel, &$where) {
                $where[$column] = $value;

                return $counterLogModel;
            });
        $counterLogModel->shouldReceive('delete')
            ->andReturnUsing(function () use (&$where, &$deletions) {
                $deletions[] = $where;
                $where = [];

                return 1;
            });
        $counter->shouldReceive('newModel')->andReturn($counterLogModel);

        $user = $this->getUser();
        $user->shouldReceive('getId')->andReturn($userId);

        $counter->remove($targetId, $user);

        $counter->setGuest(true);

        $guest = $this->getGuest();
        $guest->shouldReceive('getId')->andReturn('');

        $counter->remove($targetId, $guest);

        $counter->remove($targetId);

        $userScope = [
            'target_id' => $targetId,
            'user_id' => $userId,
            'counter_name' => $counterName,
            'counter_option' => '',
        ];

        $guestScope = [
            'target_id' => $targetId,
            'ipaddress' => '127.0.0.1',
            'user_id' => '',
            'counter_name' => $counterName,
            'counter_option' => '',
        ];

        $this->assertSame(
            [
                $userScope,
                $guestScope,
                $guestScope,
            ],
            $deletions,
        );
    }

    /**
     * test get point sum
     */
    public function test_get_point(): void
    {
        $counterName = 'test';
        $counter = $this->getCounter($counterName);
        $targetId = 'targetId';
        $userId = 'userId';
        $point = 10;

        $counterLogModel = $this->getCounterLogModel();
        $counterLogModel->shouldReceive('sum')->andReturn($point);
        $counterLogModel->shouldReceive('where')->andReturnSelf();
        $counter->shouldReceive('newModel')->andReturn($counterLogModel);

        $result = $counter->getPoint($targetId);

        $this->assertEquals($point, $result);
    }

    /**
     * test get users
     */
    public function test_get_users(): void
    {
        $counterName = 'test';
        $counter = $this->getCounter($counterName);
        $targetId = 'targetId';
        $userId = 'userId';
        $user = 'user';

        $counterLogModel = $this->getCounterLogModel();
        $returnLogModel = M::mock('stdClass');
        $returnLogModel->user = $user;

        $counterLogModel->shouldReceive('get')
            ->andReturn([$returnLogModel]);
        $counterLogModel->shouldReceive('where')
            ->once()
            ->with('target_id', $targetId)
            ->andReturnSelf();
        $counterLogModel->shouldReceive('where')
            ->once()
            ->with('counter_name', $counterName)
            ->andReturnSelf();
        $counterLogModel->shouldReceive('where')
            ->once()
            ->with('counter_option', '')
            ->andReturnSelf();
        $counter->shouldReceive('newModel')->andReturn($counterLogModel);

        $result = $counter->getUsers($targetId);

        $this->assertEquals($user, $result[0]);
    }

    /**
     * get counter instance
     *
     * @param string $name counter name
     * @param array $options counter options
     *
     * @return Counter&MockInterface
     */
    private function getCounter($name, array $options = [])
    {
        /** @var Counter&MockInterface $counter */
        $counter = M::mock(
            Counter::class,
            [
                $this->request,
                $name,
                $options,
            ],
        );

        $counter->shouldAllowMockingProtectedMethods()->makePartial();

        return $counter;
    }

    /**
     * get User instance
     *
     * @return UserInterface&MockInterface
     */
    private function getUser()
    {
        $user = M::mock(
            'Xpressengine\User\Models\User',
            'Xpressengine\User\UserInterface',
        );

        return $user;
    }

    /**
     * get Guest instance
     *
     * @return UserInterface&MockInterface
     */
    private function getGuest()
    {
        $guest = M::mock(
            'Xpressengine\User\Models\Guest',
            'Xpressengine\User\UserInterface',
        );

        return $guest;
    }

    /**
     * get CounterLog instance
     *
     * @return Mock
     */
    private function getCounterLogModel()
    {
        return M::mock('Xpressengine\Counter\Models\CounterLog')
            ->shouldAllowMockingProtectedMethods()
            ->makePartial();
    }
}
