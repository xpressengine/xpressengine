<?php

/**
 * Class PermissionUIObjectTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Permission;

use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Permission\Components\UIObjects\PermissionUIObject;
use Xpressengine\Presenter\Html\FrontendHandler;

/**
 * Class PermissionUIObjectTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PermissionUIObjectTest extends TestCase
{
    public function test_escapes_data_attributes(): void
    {
        $uiObject = new PermissionUIObject(
            new FrontendHandler([]),
            new Container(),
            [],
        );

        $method = new ReflectionMethod($uiObject, 'buildPermissionHtml');

        $html = $method->invoke(
            $uiObject,
            "access' onmouseover='alert(1)",
            "{'x':'y'}",
        );

        self::assertStringNotContainsString("onmouseover='alert(1)'", $html);
        self::assertStringContainsString(
            'data-title=\'access&#039; onmouseover=&#039;alert(1)\'',
            $html,
        );
        self::assertStringContainsString(
            'data-data=\'{&#039;x&#039;:&#039;y&#039;}\'',
            $html,
        );
    }
}
