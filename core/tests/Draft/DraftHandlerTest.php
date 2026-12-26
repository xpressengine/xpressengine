<?php

/**
 * Class DraftHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Draft
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Draft;

use Illuminate\Auth\AuthManager;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Draft\DraftEntity;
use Xpressengine\Draft\DraftHandler;
use Xpressengine\Draft\DraftRepository;
use Xpressengine\User\UserInterface;

/**
 * Class DraftHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Draft
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DraftHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_get_draft(): void
    {
        list($repo, $auth) = $this->getMocks();

        $instance = new DraftHandler($repo, $auth);

        /** @var DraftEntity&MockInterface $mockEntity1 */
        $mockEntity1 = m::mock('Xpressengine\Draft\DraftEntity');
        /** @var DraftEntity&MockInterface $mockEntity2 */
        $mockEntity2 = m::mock('Xpressengine\Draft\DraftEntity');

        /** @var UserInterface&MockInterface $mockUser */
        $mockUser = m::mock('Xpressengine\User\UserInterface');
        $mockUser->shouldReceive('getId')->andReturn('userId');

        $auth->shouldReceive('user')->andReturn($mockUser);

        $repo->shouldReceive('fetch')
            ->once()
            ->with([
                'user_id' => 'userId',
                'key' => 'someKey',
            ])
            ->andReturn([
                $mockEntity1,
                $mockEntity2,
            ]);

        $drafts = $instance->get('someKey');

        $this->assertEquals(2, count($drafts));
    }

    public function test_get_by_id(): void
    {
        list($repo, $auth) = $this->getMocks();

        $instance = new DraftHandler($repo, $auth);

        /** @var DraftEntity&MockInterface $mockEntity */
        $mockEntity = m::mock('Xpressengine\Draft\DraftEntity');

        $repo->shouldReceive('find')
            ->once()
            ->with('xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx')
            ->andReturn($mockEntity);

        $draft = $instance->getById('xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx');

        $this->assertEquals($mockEntity, $draft);
    }

    public function test_set_draft()
    {
        list($repo, $auth) = $this->getMocks();

        $instance = new DraftHandler($repo, $auth);

        /** @var UserInterface&MockInterface $mockUser */
        $mockUser = m::mock('Xpressengine\User\UserInterface');
        $mockUser->shouldReceive('getId')->andReturn('userId');

        $auth->shouldReceive('guest')->andReturn(false);
        $auth->shouldReceive('user')->andReturn($mockUser);

        $repo->shouldReceive('insert')
            ->once()
            ->with(m::on(function ($entity) {
                return (
                    $entity->user_id == 'userId'
                    && $entity->key == 'someKey'
                    && $entity->val == 'foo'
                    && $entity->etc == serialize(['baz' => 'qux'])
                );
            }));

        $instance->set('someKey', 'foo', ['baz' => 'qux']);
    }

    public function test_set_returns_null_when_user_is_guest(): void
    {
        list($repo, $auth) = $this->getMocks();

        $instance = new DraftHandler($repo, $auth);

        /** @var UserInterface&MockInterface $mockUser */
        $mockUser = m::mock('Xpressengine\User\UserInterface');
        $mockUser->shouldReceive('getId')->andReturn('userId');

        $auth->shouldReceive('guest')->andReturn(true);

        $result = $instance->set('someKey', ['foo' => 'bar']);

        $this->assertNull($result);
    }

    public function test_put_draft(): void
    {
        list($repo, $auth) = $this->getMocks();

        $instance = new DraftHandler($repo, $auth);

        $repo->shouldReceive('find')
            ->once()
            ->with('xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx')
            ->andReturnNull();

        $this->assertNull($instance->put('xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx', 'foo'));

        /** @var DraftEntity&MockInterface $mockEntity */
        $mockEntity = m::mock('Xpressengine\Draft\DraftEntity');
        $mockEntity->shouldReceive('offsetSet');

        $repo->shouldReceive('find')
            ->once()
            ->with('xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx')
            ->andReturn($mockEntity);
        $repo->shouldReceive('update')
            ->once()
            ->with($mockEntity)
            ->andReturn($mockEntity);

        $instance->put(
            'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx',
            'foo',
            ['baz' => 'qux'],
        );
    }

    public function test_remove_draft(): void
    {
        list($repo, $auth) = $this->getMocks();

        $instance = new DraftHandler($repo, $auth);

        /** @var DraftEntity&MockInterface $mockEntity */
        $mockEntity = m::mock('Xpressengine\Draft\DraftEntity');

        $repo->shouldReceive('delete')
            ->once()
            ->with($mockEntity);

        $instance->remove($mockEntity);
    }

    public function test_draft_exists(): void
    {
        list($repo, $auth) = $this->getMocks();

        $instance = new DraftHandler($repo, $auth);

        /** @var DraftEntity&MockInterface $mockEntity1 */
        $mockEntity1 = m::mock('Xpressengine\Draft\DraftEntity');
        /** @var DraftEntity&MockInterface $mockEntity2 */
        $mockEntity2 = m::mock('Xpressengine\Draft\DraftEntity');

        /** @var UserInterface&MockInterface $mockUser */
        $mockUser = m::mock('Xpressengine\User\UserInterface');
        $mockUser->shouldReceive('getId')->andReturn('userId');

        $auth->shouldReceive('user')->andReturn($mockUser);

        $repo->shouldReceive('fetch')
            ->once()
            ->with([
                'user_id' => 'userId',
                'key' => 'someKey',
            ])
            ->andReturn(
                [
                    $mockEntity1,
                    $mockEntity2,
                ],
            );

        $this->assertTrue($instance->exists('someKey'));
    }

    /**
     * @return array{
     *     0: DraftRepository&MockInterface,
     *     1: AuthManager&MockInterface
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Draft\DraftRepository'),
            m::mock('Illuminate\Auth\AuthManager'),
        ];
    }
}
