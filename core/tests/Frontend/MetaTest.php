<?php

/**
 * Class MetaTest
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
use Xpressengine\Presenter\Html\Tags\Meta;

/**
 * Class MetaTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MetaTest extends TestCase
{
    /**
     * @var Meta
     */
    protected $meta;

    public function test_duplicate_alias(): void
    {
        $meta = new Meta('a');
        $meta
            ->httpEquiv('httpEquiv')
            ->content('aa')
            ->load();

        $meta = new Meta('b');
        $meta
            ->httpEquiv('httpEquiv')
            ->content('bb')
            ->load();

        $meta = new Meta('a');
        $meta
            ->httpEquiv('httpEquiv')
            ->content('cc')
            ->load();

        $output = Meta::output();

        $this->assertStringContainsString(
            '<meta http-equiv="httpEquiv" content="cc">',
            $output,
        );
        $this->assertStringContainsString(
            '<meta http-equiv="httpEquiv" content="bb">',
            $output,
        );
        $this->assertStringNotContainsString(
            '<meta http-equiv="httpEquiv" content="aa">',
            $output,
        );
    }

    public function test_unload(): void
    {
        $meta = new Meta('a');
        $meta
            ->httpEquiv('httpEquiv')
            ->content('aa')
            ->load();

        $meta = new Meta('b');
        $meta
            ->httpEquiv('httpEquiv')
            ->content('bb')
            ->load();

        $meta = new Meta('c');
        $meta
            ->httpEquiv('httpEquiv')
            ->content('cc')
            ->load();

        $meta = new Meta('a');
        $meta->unload();

        $output = Meta::output();

        $this->assertStringContainsString(
            '<meta http-equiv="httpEquiv" content="cc">',
            $output,
        );
        $this->assertStringContainsString(
            '<meta http-equiv="httpEquiv" content="bb">',
            $output,
        );
        $this->assertStringNotContainsString(
            '<meta http-equiv="httpEquiv" content="aa">',
            $output,
        );
    }

    public function test_output(): void
    {
        $meta = new Meta();
        $meta
            ->name('keyword')
            ->content('key, word')
            ->load();

        $this->assertEquals(
            '<meta name="keyword" content="key, word">',
            trim(Meta::output()),
        );
    }

    public function test_charset(): void
    {
        $meta = new Meta();
        $meta->charset('UTF-8')->load();

        $output = Meta::output();

        $this->assertEquals('<meta charset="UTF-8">', trim($output));
    }

    public function test_property(): void
    {
        $meta = new Meta();
        $meta->property('keywords')->load();

        $output = Meta::output();

        $this->assertEquals('<meta property="keywords">', trim($output));
    }

    public function test_output_multi(): void
    {
        $meta = new Meta();
        $meta
            ->name('keyword')
            ->content('k,e,y')
            ->load();

        $meta = new Meta();
        $meta
            ->name('description')
            ->content('d,e,s,c')
            ->load();

        $meta = new Meta();
        $meta
            ->httpEquiv('a')
            ->content('b')
            ->load();

        $output = Meta::output();

        $this->assertEquals(
            '<meta name="keyword" content="k,e,y">
<meta name="description" content="d,e,s,c">
<meta http-equiv="a" content="b">',
            trim($output),
        );
    }

    protected function setUp(): void
    {
        Meta::init();

        $this->meta = new Meta();

        parent::setUp();
    }
}
