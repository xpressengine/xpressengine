<?php

/**
 * Class ApplicationPathTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;
use Xpressengine\Foundation\Application;

/**
 * Class ApplicationPathTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ApplicationPathTest extends TestCase
{
    public function test_storage_changes_isolate_installation_version_and_proxies(): void
    {
        /** @var Application $app */
        $app = $this->app;
        $original = storage_path();
        $directory = sys_get_temp_dir().'/xe-storage-'.bin2hex(random_bytes(8));
        mkdir($directory.'/app', 0700, true);

        try {
            $app->useStoragePath($directory);

            $this->assertNull($app->getInstalledVersion());

            file_put_contents($directory.'/app/installed', "3.1.3\n");

            $this->assertSame('3.1.3', $app->getInstalledVersion());

            $app->useStoragePath($directory.'/other');

            $this->assertNull($app->getInstalledVersion());
            $this->assertSame($directory.'/other/app/interception', app('path.proxies'));
        } finally {
            $app->useStoragePath($original);

            (new Filesystem())->deleteDirectory($directory);
        }
    }
}
