<?php

/**
 * Class FileLoaderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Interception;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\Interception\Proxy\Loaders\FileLoader;
use Xpressengine\Interception\Proxy\ProxyConfig;
use Xpressengine\Interception\Proxy\ProxyDefinition;

/**
 * Class FileLoaderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FileLoaderTest extends TestCase
{
    public function test_generated_code_uses_private_permissions(): void
    {
        $directory = sys_get_temp_dir().'/xe-proxy-'.bin2hex(random_bytes(8));

        try {
            $loader = new FileLoader($directory);
            $config = new ProxyConfig(FileLoaderTarget::class);
            $class = $config->getProxyName();

            $loader->load(
                new ProxyDefinition(
                    $config,
                    '<?php class '.$class.' extends '.FileLoaderTarget::class.' {}',
                ),
            );

            $this->assertSame(42, (new $class())->answer());

            if (PHP_OS_FAMILY !== 'Windows') {
                $this->assertSame(0700, fileperms($directory) & 0777);
                $this->assertSame(0600, fileperms($loader->getProxyPath($class)) & 0777);
            }
        } finally {
            (new Filesystem())->deleteDirectory($directory);
        }
    }

    public function test_symlinked_proxy_directory_is_not_loaded_or_written(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('Creating symbolic links requires host privileges on Windows.');
        }

        $root = sys_get_temp_dir().'/xe-proxy-link-'.bin2hex(random_bytes(8));
        mkdir($root.'/outside', 0700, true);

        symlink($root.'/outside', $root.'/proxies');

        try {
            $config = new ProxyConfig(FileLoaderTarget::class);
            $loader = new FileLoader($root.'/proxies');

            $this->expectException(RuntimeException::class);

            $loader->load(new ProxyDefinition($config, '<?php'));
        } finally {
            $this->assertSame([], glob($root.'/outside/*'));

            unlink($root.'/proxies');

            (new Filesystem())->deleteDirectory($root);
        }
    }
}

/**
 * Class FileLoaderTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FileLoaderTarget
{
    public function answer(): int
    {
        return 42;
    }
}
