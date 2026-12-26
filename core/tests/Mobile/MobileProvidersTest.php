<?php

/**
 * Class MobileProvidersTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Mobile
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

declare(strict_types=1);

namespace Xpressengine\Tests\Mobile;

use Detection\MobileDetect;
use Illuminate\Container\Container;
use Illuminate\Cookie\CookieJar;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\PhpEngine;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\Mobile\MobileDetector;
use Xpressengine\Mobile\Providers\MobileBladeServiceProvider;
use Xpressengine\Mobile\Providers\MobileServiceProvider;
use Xpressengine\Mobile\Stores\MobileModeCookieStore;

/**
 * Class MobileProvidersTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Mobile
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MobileProvidersTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_rebind_persists_blade_and_detector_choices(): void
    {
        $previous = Container::getInstance();
        $facadeApp = Facade::getFacadeApplication();
        $files = new Filesystem();
        $template = tempnam(sys_get_temp_dir(), 'xe-device-');

        self::assertNotFalse($template);

        try {
            $app = new Application();
            Facade::setFacadeApplication($app);
            Facade::clearResolvedInstance('blade.compiler');

            $cookies = new CookieJar();
            $app->instance('cookie', $cookies);
            $app->instance('request', Request::create('/?_m=1'));

            $blade = new BladeCompiler($files, sys_get_temp_dir());
            $app->instance('blade.compiler', $blade);
            $app->register(MobileServiceProvider::class);
            /** @var MobileBladeServiceProvider $provider */
            $provider = $app->getProvider(MobileBladeServiceProvider::class);
            $provider->boot();

            self::assertInstanceOf(MobileDetect::class, $app->make(MobileDetect::class));
            self::assertSame($app->make(MobileDetector::class), $app->make('xe.mobile'));

            $files->put($template, $blade->compileString(
                '@mobileonly mobile @endmobileonly @desktoponly desktop @enddesktoponly',
            ));

            $engine = new PhpEngine($files);

            self::assertSame('mobile', trim($engine->get($template)));
            self::assertSame('1', $cookies->queued('mobile')->getValue());

            $app->instance('request', Request::create(
                '/?_m=0',
                cookies: ['mobile' => '1'],
            ));

            self::assertSame('desktop', trim($engine->get($template)));
            self::assertSame('0', $cookies->queued('mobile')->getValue());
        } finally {
            $files->delete($template);

            Facade::clearResolvedInstance('blade.compiler');
            Facade::setFacadeApplication($facadeApp);
            Container::setInstance($previous);
        }
    }

    public function test_only_valid_cookies_override_device(): void
    {
        $cookies = new CookieJar();
        $store = new MobileModeCookieStore($cookies);

        foreach ([
            [
                '1',
                true,
            ],
            [
                '0',
                false,
            ],
            [
                'yes',
                null,
            ],
            [
                '',
                null,
            ],
        ] as [$cookie, $expected]) {
            self::assertSame($expected, $store->resolve(Request::create(
                '/',
                cookies: ['mobile' => $cookie],
            )));
        }

        self::assertNull($store->resolve(Request::create('/')));

        self::assertFalse($cookies->hasQueued('mobile'));
    }
}
