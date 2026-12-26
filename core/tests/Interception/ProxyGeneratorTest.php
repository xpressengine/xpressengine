<?php

/**
 * Class ProxyGeneratorTest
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
use Xpressengine\Interception\Proxy\Loaders\EvalLoader;
use Xpressengine\Interception\Proxy\Loaders\FileLoader;
use Xpressengine\Interception\Proxy\Pipes\ClassPipe;
use Xpressengine\Interception\Proxy\Pipes\MethodDefinitionPipe;
use Xpressengine\Interception\Proxy\ProxyConfig;
use Xpressengine\Interception\Proxy\ProxyGenerator;

/**
 * Class ProxyGeneratorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ProxyGeneratorTest extends TestCase
{
    public function test_generate_with_eval_loader(): void
    {
        $generator = new ProxyGenerator(
            new EvalLoader(),
            [new ClassPipe(), new MethodDefinitionPipe()],
        );

        $class = $generator->generate(EvalTarget::class);

        $this->assertSame('Proxy_Xpressengine_Tests_Interception_EvalTarget', $class);
        $this->assertInstanceOf(EvalTarget::class, new $class());
    }

    public function test_cache_skips_stale_and_clears_proxy_files(): void
    {
        $directory = sys_get_temp_dir().'/xe-generation-'.bin2hex(random_bytes(8));
        mkdir($directory, 0700);

        try {
            $loader = new FileLoader($directory);

            $generator = new ProxyGenerator(
                $loader,
                [
                    new ClassPipe(),
                    new MethodDefinitionPipe(),
                ],
            );

            $config = new ProxyConfig(FileTarget::class);
            $legacy = $directory.'/'.$config->getProxyName().'.v6.php';
            file_put_contents($legacy, '<?php throw new LogicException("Stale proxy");');

            chmod($legacy, 0600);

            $class = $generator->generate(FileTarget::class);

            $this->assertInstanceOf(FileTarget::class, new $class());
            $this->assertTrue($loader->isProxyFileValid($config));
            $this->assertSame($class, $generator->generate(FileTarget::class));

            $generator->clear();

            $this->assertFalse($loader->hasProxyFile($class));
            $this->assertFileDoesNotExist($legacy);
        } finally {
            (new Filesystem())->deleteDirectory($directory);
        }
    }
}

/**
 * Class EvalTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class EvalTarget
{
}

/**
 * Class FileTarget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Interception
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class FileTarget
{
}
