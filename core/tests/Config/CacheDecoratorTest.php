<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */

namespace Xpressengine\Tests\Config;

use Mockery as m;
use PHPUnit\Framework\TestCase;
use stdClass;
use Xpressengine\Config\Repositories\CacheDecorator;

class CacheDecoratorTest extends TestCase
{
    public function tearDown(): void
    {
        m::close();
    }

    public function testFind()
    {
        list($repo, $cache) = $this->getMocks();

        $instance = $this->getMockBuilder(CacheDecorator::class)
            ->setConstructorArgs([
                $repo,
                $cache,
            ])
            ->onlyMethods(['getData'])->getMock();

        $mockItem1 = new stdClass;
        $mockItem1->name = 'foo';
        $mockItem2 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem2->name = 'foo.bar';

        $mockItem3 = new stdClass;
        $mockItem3->name = 'baz';
        $calls = $this->exactly(2);

        $instance->expects($calls)->method('getData')
            ->willReturnCallback(function ($siteKey, $head) use (
                $calls,
                $mockItem1,
                $mockItem2,
                $mockItem3,
            ) {
                $first = $calls->numberOfInvocations() === 1;
                $this->assertSame('default', $siteKey);
                $this->assertSame($first ? 'foo' : 'baz', $head);

                return $first ? [
                    $mockItem1,
                    $mockItem2,
                ] : [$mockItem3];
            });

        $config = $instance->find('default', 'foo.bar');
        $this->assertInstanceOf('Xpressengine\Config\ConfigEntity', $config);

        $config = $instance->find('default', 'baz.qux');
        $this->assertNull($config);
    }

    public function testFetchAncestor()
    {
        list($repo, $cache) = $this->getMocks();

        $instance = $this->getMockBuilder(CacheDecorator::class)
            ->setConstructorArgs([
                $repo,
                $cache,
            ])
            ->onlyMethods(['getData'])->getMock();

        $mockItem1 = new stdClass;
        $mockItem1->name = 'foo';
        $mockItem2 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem2->name = 'foo.bar';
        $instance->expects($this->once())->method('getData')->with('default', 'foo')->willReturn([
            $mockItem1,
            $mockItem2,
        ]);

        $ancestor = $instance->fetchAncestor('default', 'foo.bar');
        $this->assertInstanceOf('stdClass', $ancestor[0]);
    }

    public function testFetchDescendant()
    {
        list($repo, $cache) = $this->getMocks();

        $instance = $this->getMockBuilder(CacheDecorator::class)
            ->setConstructorArgs([
                $repo,
                $cache,
            ])
            ->onlyMethods(['getData'])->getMock();

        $mockItem1 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem1->name = 'foo';
        $mockItem2 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem2->name = 'foo.bar';
        $mockItem3 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem3->name = 'foo.bar.baz';
        $mockItem4 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem4->name = 'foo.bar.qux';
        $instance->expects($this->exactly(2))->method('getData')->with('default', 'foo')->willReturn([
            $mockItem1,
            $mockItem2,
            $mockItem3,
            $mockItem4,
        ]);

        $descendant = $instance->fetchDescendant('default', 'foo.bar');
        $this->assertEquals(2, count($descendant));

        $descendant = $instance->fetchDescendant('default', 'foo');
        $this->assertEquals(3, count($descendant));
    }

    public function testRolledBackConfigIsNotPublishedToCache()
    {
        $repo = m::mock(\Xpressengine\Config\Repositories\DatabaseRepository::class);
        $cache = m::mock('Illuminate\Contracts\Cache\Repository');
        $cache->shouldReceive('get')->once()->with('config@default:document')->andReturn(null);
        $cache->shouldNotReceive('put');
        $repo->shouldReceive('inTransaction')->andReturn(true, false);
        $pending = new \Xpressengine\Config\ConfigEntity(['name' => 'document.sandbox']);
        $repo->shouldReceive('find')->with('default', 'document.sandbox')->andReturn($pending);
        $repo->shouldReceive('find')->with('default', 'document')->andReturn(null);
        $instance = new CacheDecorator($repo, $cache);

        $this->assertSame($pending, $instance->find('default', 'document.sandbox'));
        $this->assertNull($instance->find('default', 'document.sandbox'));
    }

    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Config\ConfigRepository'),
            m::mock('Illuminate\Contracts\Cache\Repository'),
        ];
    }
}
