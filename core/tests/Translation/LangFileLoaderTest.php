<?php
/**
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace Xpressengine\Tests\Translation;

use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Translation\LangData;
use Xpressengine\Translation\Loaders\LangFileLoader;

class LangFileLoaderTest extends TestCase
{
    public function tearDown(): void
    {
        m::close();
    }

    public function testFileLoad()
    {
        $fileSystem = $this->getFileSystem();
        $fileSystem->shouldReceive('isFile')->once()->with('groupKey.php')->andReturn(true);
        $fileSystem->shouldReceive('getRequire')->once()->with('groupKey.php')->andReturn(['xe' => ['en' => 'cms']]);

        $loader = new LangFileLoader($fileSystem);
        $expected = new LangData();
        $expected->setLine('xe', 'en', 'cms');
        $this->assertEquals($expected, $loader->load('groupKey.php'));
    }

    protected function getFileSystem()
    {
        return m::mock('Illuminate\Filesystem\Filesystem');
    }
}
