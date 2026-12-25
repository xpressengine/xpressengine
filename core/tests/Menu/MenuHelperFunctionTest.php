<?php

/**
 * Class MenuHelperFunctionTest
 *
 * @category    Test
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Menu;

use PHPUnit\Framework\TestCase;

/**
 * Class MenuHelperFunctionTest
 *
 * @category    Test
 * @package     Xpressengine\Tests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuHelperFunctionTest extends TestCase
{
    /**
     * 모듈 접두사를 제거하고 접두사가 없는 값과 대소문자도 그대로 처리한다.
     */
    public function test_shortens_module_id(): void
    {
        self::assertSame('xpressengine@board', short_module_id('module/xpressengine@board'));
        self::assertSame('xpressengine@board', short_module_id('MODULE/xpressengine@board'));
        self::assertSame('xpressengine@board', short_module_id('xpressengine@board'));
        self::assertSame('prefix/board', short_module_id('prefix/module/board'));
    }

    /**
     * 모듈 접두사가 없을 때만 붙이고 이미 포함된 접두사는 원본을 보존한다.
     */
    public function test_expands_module_id(): void
    {
        self::assertSame('module/xpressengine@board', full_module_id('xpressengine@board'));
        self::assertSame(
            'MODULE/xpressengine@board',
            full_module_id('MODULE/xpressengine@board'),
        );
        self::assertSame('prefix/module/board', full_module_id('prefix/module/board'));
        self::assertSame('module/', full_module_id(''));
    }
}
