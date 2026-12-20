<?php

/**
 * Class IconFileTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Frontend;

use Xpressengine\Presenter\Html\Tags\IconFile;

final class IconFileTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var IconFile
     */
    protected $iconFile;

    public function testAppleIconsRetainEachDeclaredSize(): void
    {
        (new IconFile('small.png'))->appleTouchIcon()
            ->sizes('57x57')
            ->load();
        (new IconFile('large.png'))->appleTouchIcon()
            ->sizes('180x180')
            ->load();

        $output = IconFile::output();

        $this->assertStringContainsString('sizes="57x57" href="small.png"', $output);
        $this->assertStringContainsString('sizes="180x180" href="large.png"', $output);
    }

    public function testOutput(): void
    {
        $iconFile = new IconFile('path/to/file.ico');
        $iconFile->load();

        $output = IconFile::output();

        $this->assertEquals(
            '<link rel="shortcut icon" type="image/x-icon" href="path/to/file.ico">',
            trim($output),
        );
    }

    public function testSizes()
    {
        $this->iconFile->appleTouchIcon()->sizes('57x57')->load();
        $output = $this->iconFile->output();

        $this->assertEquals(
            '<link rel="apple-touch-icon" sizes="57x57" href="path/to/file.ico">',
            trim($output),
        );
    }

    public function testType()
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
