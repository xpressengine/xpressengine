<?php

/**
 * Class CacheDecoratorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Config;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Cache\Repository;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use stdClass;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigRepository;
use Xpressengine\Config\Repositories\CacheDecorator;
use Xpressengine\Config\Repositories\DatabaseRepository;

/**
 * Class CacheDecoratorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CacheDecoratorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_finds_configuration_by_key()
    {
        list($repo, $cache) = $this->getMocks();

        /** @var CacheDecorator&MockObject $instance */
        $instance = $this->getMockBuilder(CacheDecorator::class)
            ->setConstructorArgs([
                $repo,
                $cache,
            ])
            ->onlyMethods(['getData'])
            ->getMock();

        $mockItem1 = new stdClass;
        $mockItem1->name = 'foo';

        /** @var ConfigEntity&MockInterface $mockItem2 */
        $mockItem2 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem2->name = 'foo.bar';

        $mockItem3 = new stdClass;
        $mockItem3->name = 'baz';

        $calls = $this->exactly(2);

        $instance->expects($calls)
            ->method('getData')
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

    public function test_fetch_ancestor(): void
    {
        list($repo, $cache) = $this->getMocks();

        /** @var CacheDecorator&MockObject $instance */
        $instance = $this->getMockBuilder(CacheDecorator::class)
            ->setConstructorArgs([
                $repo,
                $cache,
            ])
            ->onlyMethods(['getData'])
            ->getMock();

        $mockItem1 = new stdClass;
        $mockItem1->name = 'foo';

        /** @var ConfigEntity&MockInterface $mockItem2 */
        $mockItem2 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem2->name = 'foo.bar';

        $instance->expects($this->once())
            ->method('getData')
            ->with('default', 'foo')
            ->willReturn([
                $mockItem1,
                $mockItem2,
            ]);

        $ancestor = $instance->fetchAncestor('default', 'foo.bar');

        $this->assertInstanceOf('stdClass', $ancestor[0]);
    }

    public function test_fetch_descendant(): void
    {
        list($repo, $cache) = $this->getMocks();

        /** @var CacheDecorator&MockObject $instance */
        $instance = $this->getMockBuilder(CacheDecorator::class)
            ->setConstructorArgs([
                $repo,
                $cache,
            ])
            ->onlyMethods(['getData'])
            ->getMock();

        /** @var ConfigEntity&MockInterface $mockItem1 */
        $mockItem1 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem1->name = 'foo';

        /** @var ConfigEntity&MockInterface $mockItem2 */
        $mockItem2 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem2->name = 'foo.bar';

        /** @var ConfigEntity&MockInterface $mockItem3 */
        $mockItem3 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem3->name = 'foo.bar.baz';

        /** @var ConfigEntity&MockInterface $mockItem4 */
        $mockItem4 = m::mock('Xpressengine\Config\ConfigEntity');
        $mockItem4->name = 'foo.bar.qux';

        $instance->expects($this->exactly(2))
            ->method('getData')
            ->with(
                'default',
                'foo',
            )
            ->willReturn([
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

    public function test_late_fill_cannot_republish_a_superseded_registration_policy(): void
    {
        [$repo] = $this->getMocks();
        $cache = new CacheRepository(new ArrayStore);
        $reader = new CacheDecorator($repo, $cache);
        $writer = new CacheDecorator($repo, $cache);
        $root = new ConfigEntity(['name' => 'user']);
        $old = new ConfigEntity(['site_key' => 'default', 'name' => 'user.register']);
        $new = clone $old;
        $repo->shouldReceive('find')->with('default', 'user')->andReturn($root);
        $repo->shouldReceive('save')->with($new)->once()->andReturn($new);
        $repo->shouldReceive('fetchDescendant')->once()->andReturnUsing(
            static function () use ($writer, $old, $new) {
                $writer->save($new);

                return [$old];
            },
        );
        $repo->shouldReceive('fetchDescendant')->once()->andReturn([$new]);

        self::assertSame($old, $reader->find('default', 'user.register'));
        self::assertSame($new, $reader->find('default', 'user.register'));
        self::assertSame($new, $writer->find('default', 'user.register'));
    }

    public function test_rollback_keeps_config_out_of_cache(): void
    {
        /** @var DatabaseRepository&MockInterface $repo */
        $repo = m::mock(DatabaseRepository::class);
        /** @var Repository&MockInterface $cache */
        $cache = m::mock('Illuminate\Contracts\Cache\Repository');
        $cache->shouldReceive('get')
            ->once()
            ->with('config@default:document:generation')
            ->andReturn('current');
        $cache->shouldReceive('get')
            ->once()
            ->with('config@default:document:current')
            ->andReturn(null);
        $cache->shouldNotReceive('put');

        $repo->shouldReceive('inTransaction')->andReturn(true, false);

        $pending = new ConfigEntity(['name' => 'document.sandbox']);

        $repo->shouldReceive('find')
            ->with('default', 'document.sandbox')
            ->andReturn($pending);
        $repo->shouldReceive('find')
            ->with('default', 'document')
            ->andReturn(null);

        $instance = new CacheDecorator($repo, $cache);

        $this->assertSame($pending, $instance->find('default', 'document.sandbox'));
        $this->assertNull($instance->find('default', 'document.sandbox'));
    }

    /**
     * @return array{
     *     0: ConfigRepository&MockInterface,
     *     1: Repository&MockInterface
     * }
     */
    private function getMocks()
    {
        return [
            m::mock('Xpressengine\Config\ConfigRepository'),
            m::mock('Illuminate\Contracts\Cache\Repository'),
        ];
    }
}
