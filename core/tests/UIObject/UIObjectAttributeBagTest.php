<?php

/**
 * Class UIObjectAttributeBagTest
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

use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\TestCase;
use Xpressengine\UIObject\Blade\UIObjectAttributeBag;

/**
 * Class UIObjectAttributeBagTest
 *
 * @category    UIObject
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectAttributeBagTest extends TestCase
{
    public function test_stringifies_boolean_attributes_and_merges_slot(): void
    {
        $bag = new UIObjectAttributeBag([
            'required' => true,
            'disabled' => false,
            'label' => '제목',
        ]);

        $arguments = $bag->toArguments(new ComponentSlot('  hello  '));

        self::assertSame('required', $arguments['required']);
        self::assertSame('제목', $arguments['label']);
        self::assertSame('hello', $arguments['slot']);
        self::assertSame('hello', $arguments['content']);
        self::assertArrayNotHasKey('disabled', $arguments);
    }
}
