<?php

/**
 * Class IconFileTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Frontend;

use Xpressengine\Presenter\Html\Tags\IconFile;

/**
 * Class IconFileTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class IconFileTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var IconFile
     */
    protected $iconFile;

    public function test_apple_icons_retain_each_declared_size(): void
    {
        (new IconFile('small.png'))
            ->appleTouchIcon()
            ->sizes('57x57')
            ->load();

        (new IconFile('large.png'))
            ->appleTouchIcon()
            ->sizes('180x180')
            ->load();

        $output = IconFile::output();

        $this->assertStringContainsString('sizes="57x57" href="small.png"', $output);
        $this->assertStringContainsString('sizes="180x180" href="large.png"', $output);
    }

    public function test_output(): void
    {
        $iconFile = new IconFile('path/to/file.ico');
        $iconFile->load();

        $output = IconFile::output();

        $this->assertEquals(
            '<link rel="shortcut icon" type="image/x-icon" href="path/to/file.ico">',
            trim($output),
        );
    }

    public function test_renders_the_configured_icon_sizes()
    {
        $this->iconFile
            ->appleTouchIcon()
            ->sizes('57x57')
            ->load();

        $output = $this->iconFile->output();

        $this->assertEquals(
            '<link rel="apple-touch-icon" sizes="57x57" href="path/to/file.ico">',
            trim($output),
        );
    }

    public function test_renders_the_configured_mime_type()
    {
        $this->iconFile->type('image/png')->load();
        $output = $this->iconFile->output();

        $this->assertEquals(
            '<link rel="shortcut icon" type="image/png" href="path/to/file.ico">',
            trim($output),
        );
    }

    protected function setUp(): void
    {
        IconFile::init();

        $this->iconFile = new IconFile('path/to/file.ico');

        parent::setUp();
    }
}
