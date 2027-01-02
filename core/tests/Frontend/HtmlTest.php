<?php

/**
 * Class HtmlTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Frontend;

use PHPUnit\Framework\TestCase;
use Xpressengine\Presenter\Html\Tags\Html;

/**
 * Class HtmlTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HtmlTest extends TestCase
{
    /**
     * @var Html
     */
    protected $html;

    public function test_output(): void
    {
        $html = new Html('html1');
        $html->content('<div></div>')->load();

        $output = Html::output('body.append');

        $this->assertEquals('<div></div>', trim($output));
    }

    public function test_callable_string_is_literal_content(): void
    {
        $this->assertSame('phpversion'.PHP_EOL, $this->html->content('phpversion')->render());
    }

    public function test_output_composer()
    {
        $html = new Html('hi');

        $html->content(function () {
            return 'hi';
        })->load();

        $output = Html::output('body.append');

        $this->assertEquals('hi', trim($output));
    }

    public function test_append_to(): void
    {
        $content = '<p>pp</p>';
        $this->html
            ->content($content)
            ->appendTo('head')
            ->load();

        $output = Html::output('body.append');

        $this->assertEmpty($output);

        $output = Html::output('head.append');

        $this->assertEquals($content, trim($output));
    }

    public function test_prepend_to(): void
    {
        $content = '<p>pp</p>';
        $this->html
            ->content($content)
            ->prependTo('head')
            ->load();

        $output = Html::output('body.prepend');

        $this->assertEmpty($output);

        $output = Html::output('head.prepend');

        $this->assertEquals($content, trim($output));
    }

    public function test_multiple_prepend_to(): void
    {
        $html = new Html;
        $html->content('<span>1</span>');
        $html->prependTo('head')->load();

        $html = new Html;
        $html->content('<span>2</span>');
        $html->prependTo('head')->load();

        $html = new Html;
        $html->content('<span>3</span>');
        $html->prependTo('head')->load();

        $output = Html::output('head.prepend');

        $this->assertEquals('<span>1</span>
<span>2</span>
<span>3</span>', trim($output));
    }

    public function test_omits_aliases_from_markup(): void
    {
        (new Html('----><script>alert(1)</script>'))
            ->content('<b>safe</b>')
            ->load();

        $this->assertSame('<b>safe</b>', trim(Html::output('body.append')));
    }

    protected function setUp(): void
    {
        Html::init();

        $this->html = new Html;

        parent::setUp();
    }
}
