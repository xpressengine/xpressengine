<?php

/**
 * Class MemoryDecoratorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Permission;

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;
use Xpressengine\Permission\Repositories\MemoryDecorator;

/**
 * Class MemoryDecoratorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MemoryDecoratorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_find_by_name_reuses_request_cache(): void
    {
        /** @var PermissionRepository&MockInterface $repository */
        $repository = m::mock(PermissionRepository::class);

        $permission = new Permission([
            'site_key' => 'default',
            'name' => 'board.notice',
        ]);

        $repository->shouldReceive('findByName')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($permission);

        $decorator = new MemoryDecorator($repository);

        $this->assertSame($permission, $decorator->findByName('default', 'board.notice'));
        $this->assertSame($permission, $decorator->findByName('default', 'board.notice'));
    }

    public function test_fetch_descendant_reuses_request_cache(): void
    {
        /** @var PermissionRepository&MockInterface $repository */
        $repository = m::mock(PermissionRepository::class);

        $permission = new Permission([
            'site_key' => 'default',
            'name' => 'board.notice.item',
        ]);

        $repository->shouldReceive('fetchDescendant')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn([$permission]);

        $decorator = new MemoryDecorator($repository);

        $this->assertSame(
            [$permission],
            $decorator->fetchDescendant('default', 'board.notice'),
        );
        $this->assertSame(
            [$permission],
            $decorator->fetchDescendant('default', 'board.notice'),
        );
    }

    public function test_write_operations_flush_request_cache(): void
    {
        /** @var PermissionRepository&MockInterface $repository */
        $repository = m::mock(PermissionRepository::class);

        $before = new Permission([
            'site_key' => 'default',
            'name' => 'board.notice',
        ]);

        $after = new Permission([
            'site_key' => 'default',
            'name' => 'board.notice',
        ]);

        $repository->shouldReceive('findByName')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($before);
        $repository->shouldReceive('update')
            ->once()
            ->with($before)
            ->andReturn($after);
        $repository->shouldReceive('findByName')
            ->once()
            ->with('default', 'board.notice')
            ->andReturn($after);

        $decorator = new MemoryDecorator($repository);

        $this->assertSame($before, $decorator->findByName('default', 'board.notice'));
        $this->assertSame($after, $decorator->update($before));
        $this->assertSame($after, $decorator->findByName('default', 'board.notice'));
    }
}
