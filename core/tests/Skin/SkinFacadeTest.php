<?php

/**
 * Class SkinFacadeTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Skin;

use App\Facades\XeSkin;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\Facades\Skin;
use Xpressengine\Skin\SkinHandler;

/**
 * Class SkinFacadeTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinFacadeTest extends TestCase
{
    public function test_legacy_and_core_facades_resolve_same_handler_instance(): void
    {
        $container = new Container();
        $handler = $this->createStub(SkinHandler::class);

        $container->instance(SkinHandler::class, $handler);

        Container::setInstance($container);
        Facade::setFacadeApplication($container);

        $this->assertSame($handler, Skin::getFacadeRoot());
        $this->assertSame($handler, XeSkin::getFacadeRoot());
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Container::setInstance(null);

        parent::tearDown();
    }
}
