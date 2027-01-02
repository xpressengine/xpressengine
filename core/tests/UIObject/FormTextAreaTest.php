<?php

/**
 * Class FormTextAreaTest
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

use App\UIObjects\Form\FormTextArea;
use DOMDocument;
use PHPUnit\Framework\TestCase;

/**
 * Class FormTextAreaTest
 *
 * @category    UIObject
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FormTextAreaTest extends TestCase
{
    public function test_markup_and_literal_entities_round_trip_as_text(): void
    {
        $value = 'A &amp; B </textarea><b>literal</b>';
        $html = (new FormTextArea([
            'name' => 'content',
            'label' => '<b>Label</b>',
            'description' => '<b>Description</b>',
            'value' => $value,
        ]))->render();
        $document = new DOMDocument;
        $document->loadHTML($html);

        self::assertSame($value, $document->getElementsByTagName('textarea')->item(0)->textContent);
        self::assertSame(0, $document->getElementsByTagName('b')->length);
    }

    public function test_renders_required_as_boolean_only(): void
    {
        $formTextArea = new FormTextArea([
            'name' => 'content',
            'required' => true,
        ]);

        $html = $formTextArea->render();

        self::assertStringContainsString('required', $html);
        self::assertStringNotContainsString('required="1"', $html);
    }
}
