<?php

/**
 * Class PluginRegisterTest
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
use Xpressengine\Plugin\ComponentInterface;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container;

/**
 * Class PluginRegisterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginRegisterTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_register_plugin()
    {
        $container = $this->makeContainer();
        $container->shouldReceive('set')
            ->with('module/pluginName@component', TestComponent::class)
            ->once()
            ->andReturnNull();
        $container->shouldReceive('set')
            ->with('module.module/pluginName@component', TestComponent::class)
            ->once()
            ->andReturnNull();

        $register = $this->getRegister($container);

        $register->add(TestComponent::class);
    }

    /**
     * @return Container&MockInterface
     */
    protected function makeContainer()
    {
        return Mockery::mock('\Xpressengine\Register\Container');
    }

    protected function getRegister(?Container $container = null)
    {
        if ($container === null) {
            $container = $this->makeContainer();
        }

        return new PluginRegister($container);
    }
}

/**
 * Class TestComponent
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TestComponent implements ComponentInterface
{
    protected static $id = 'module/pluginName@component';

    public static function getId()
    {
        return static::$id;
    }

    public static function setId($id)
    {
    }

    public static function setComponentInfo($key, $value = null)
    {
    }

    public static function getComponentInfo($value = null)
    {
    }

    public static function boot()
    {
    }

    public static function getSettingsURI()
    {
    }
}
