<?php

/**
 * Class UIObjectBladeBridgeTest
 *
 * @category    UIObject
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\UIObject;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Xpressengine\UIObject\Blade\UIObjectBladeBridge;
use Xpressengine\UIObject\Blade\UIObjectViewComponent;

/**
 * Class UIObjectBladeBridgeTest
 *
 * @category    UIObject
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectBladeBridgeTest extends TestCase
{
    public function test_registers_uio_component_alias(): void
    {
        $app = new \Illuminate\Foundation\Application(sys_get_temp_dir());

        $config = new Repository([
            'app' => [
                'key' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
            ],
            'view' => [
                'paths' => [
                    sys_get_temp_dir(),
                ],
                'compiled' => sys_get_temp_dir().'/uiobject-blade-tests',
            ],
        ]);

        $app->instance('config', $config);
        $app->instance(ConfigRepository::class, $config);
        $app->instance('files', new Filesystem());

        $app->register(\Illuminate\View\ViewServiceProvider::class);

        Container::setInstance($app);
        Facade::setFacadeApplication($app);

        $bridge = new UIObjectBladeBridge();
        $bridge->registerAlias('formText');

        self::assertSame(
            UIObjectViewComponent::class,
            Blade::getClassComponentAliases()['uio-form-text'],
        );
        self::assertSame(
            \Illuminate\View\DynamicComponent::class,
            Blade::getClassComponentAliases()['dynamic-component'],
        );
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }
}
