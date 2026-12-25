<?php

/**
 * Class EditorToolAttributeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Frontend;

use PHPUnit\Framework\TestCase;
use Xpressengine\Editor\Values\EditorToolAttribute;

/**
 * Class EditorToolAttributeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorToolAttributeTest extends TestCase
{
    public function test_normalizes_quoted_and_bare_attributes(): void
    {
        $attributes = EditorToolAttribute::collectFromAttributeSource(
            ' class="tool" data-mode=\'inline\' xe-tool-id=editortool/foo@bar',
        );

        $this->assertSame('class', $attributes[0]->name);
        $this->assertSame('tool', $attributes[0]->value);
        $this->assertSame('data-mode', $attributes[1]->name);
        $this->assertSame('inline', $attributes[1]->value);
        $this->assertSame('xe-tool-id', $attributes[2]->name);
        $this->assertSame('editortool/foo@bar', $attributes[2]->value);
    }
}
