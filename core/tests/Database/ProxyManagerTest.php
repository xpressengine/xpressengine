<?php

/**
 * Class ProxyManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Database;

use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Database\Exceptions\NotExistsProxyException;
use Xpressengine\Database\ProxyInterface;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Register\Container;

/**
 * Class ProxyManagerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ProxyManagerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var Container&MockInterface
     */
    protected $register;

    /**
     * tear down
     *
     * @return void
     */
    public function tearDown(): void
    {
        ProxyManager::destruct();
    }

    /**
     * set up
     *
     * @return void
     */
    public function setUp(): void
    {
        /** @var Container&MockInterface $register */
        $register = m::mock('Xpressengine\Register\Container');
        $register->shouldReceive('set');

        $this->register = $register;
    }

    /**
     * test register
     *
     * @return void
     */
    public function test_register(): void
    {
        $register = new Container;
        $proxyManager = ProxyManager::instance($register);

        $proxyInstance = $this->getProxyInstance();

        $proxyManager->register($proxyInstance);

        $this->assertSame([$proxyInstance], $proxyManager->gets());
    }

    /**
     * test get registered
     *
     * @return void
     */
    public function test_get_proxies(): void
    {
        $register = $this->register;
        $proxyManager = ProxyManager::instance($register);

        $proxyInstance = $this->getProxyInstance();

        $register->shouldReceive('get')->andReturn([
            $proxyInstance,
        ]);

        $result = $proxyManager->gets($proxyInstance);

        $this->assertInstanceOf('Xpressengine\Database\ProxyInterface', $result[0]);
    }

    /**
     * test get registered proxy
     *
     * @return void
     */
    public function test_get_proxy(): void
    {
        $this->expectException(NotExistsProxyException::class);

        $register = $this->register;
        $proxyManager = ProxyManager::instance($register);

        $proxyInstance = $this->getProxyInstance();

        $register->shouldReceive('get')
            ->with(ProxyManager::REGISTER_KEY, 'a')
            ->andReturn($proxyInstance);
        $register->shouldReceive('get')
            ->with(ProxyManager::REGISTER_KEY, 'b')
            ->andReturn(null);

        $result = $proxyManager->getProxy('a');

        $this->assertInstanceOf('Xpressengine\Database\ProxyInterface', $result);

        $proxyManager->getProxy('b');
    }

    /**
     * test proxy interface
     *
     * @return void
     */
    public function test_proxy_interface(): void
    {
        $register = $this->register;
        $proxyManager = ProxyManager::instance($register);

        /** @var VirtualConnectionInterface&MockInterface $connector */
        $connector = m::mock('Xpressengine\Database\VirtualConnectionInterface');

        $proxyInstance = $this->getProxyInstance();
        $proxyInstance->shouldReceive('set');
        $proxyInstance->shouldReceive('insert');
        $proxyInstance->shouldReceive('update');
        $proxyInstance->shouldReceive('delete');

        $register->shouldReceive('get')->andReturn([
            $proxyInstance,
        ]);

        $proxyManager->set($connector, []);
        $proxyManager->insert([]);

        $proxyManager->update([], []);
        $proxyManager->delete([]);

        /** @var DynamicQuery&MockInterface $query */
        $query = m::mock('Xpressengine\Database\DynamicQuery');

        $proxyInstance->shouldReceive('get')->andReturn($query);
        $proxyInstance->shouldReceive('first')->andReturn($query);
        $proxyInstance->shouldReceive('wheres')->andReturn($query);
        $proxyInstance->shouldReceive('orders')->andReturn($query);

        $this->assertInstanceOf(
            'Xpressengine\Database\DynamicQuery',
            $proxyManager->get($query)
        );
        $this->assertInstanceOf(
            'Xpressengine\Database\DynamicQuery',
            $proxyManager->first($query)
        );
        $this->assertInstanceOf(
            'Xpressengine\Database\DynamicQuery',
            $proxyManager->wheres($query, []),
        );
        $this->assertInstanceOf(
            'Xpressengine\Database\DynamicQuery',
            $proxyManager->orders($query, []),
        );
    }

    /**
     * @return ProxyInterface&MockInterface
     */
    private function getProxyInstance()
    {
        return m::mock('Xpressengine\Database\ProxyInterface');
    }
}
