<?php

/**
 * Class KeygenBindServiceProviderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Keygen\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Keygen\Providers;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;
use Xpressengine\Foundation\Application;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Keygen\Providers\KeygenBindServiceProvider;

/**
 * Class KeygenBindServiceProviderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Keygen\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class KeygenBindServiceProviderTest extends TestCase
{
    public function test_uuid_bindings_use_version_and_namespace(): void
    {
        $previous = Container::getInstance();

        try {
            $app = new Application(sys_get_temp_dir());
            $config = new Repository();

            $config->set(
                'xe.uid',
                [
                    'version' => 5,
                    'namespace' => 'site-A',
                ],
            );

            $app->instance(ConfigRepository::class, $config);
            (new KeygenBindServiceProvider($app))->register();

            $keygen = $app->make(Keygen::class);

            $this->assertSame(
                Uuid::uuid5(Uuid::NAMESPACE_DNS, 'site-A')->toString(),
                $keygen->generate(),
            );
            $this->assertSame($keygen, $app->make('xe.keygen'));
        } finally {
            Container::setInstance($previous);
        }
    }
}
