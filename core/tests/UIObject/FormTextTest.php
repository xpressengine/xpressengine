<?php

/**
 * Class FormTextTest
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

use App\UIObjects\Form\FormText;
use PHPUnit\Framework\TestCase;

/**
 * Class FormTextTest
 *
 * @category    UIObject
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormTextTest extends TestCase
{
    public function test_render_outputs_required_as_boolean_attribute_only(): void
    {
        $formText = new FormText([
            'name' => 'title',
            'required' => true,
        ]);

        $html = $formText->render();

        self::assertStringContainsString('required', $html);
        self::assertStringNotContainsString('required="1"', $html);
    }
}
