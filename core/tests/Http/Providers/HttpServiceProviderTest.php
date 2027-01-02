<?php

/**
 * Class HttpServiceProviderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Http\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

declare(strict_types=1);

namespace Xpressengine\Tests\Http\Providers;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Cookie\CookieJar;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Xpressengine\Foundation\Application;
use Xpressengine\Http\Providers\HttpServiceProvider;
use Xpressengine\Http\Request;

/**
 * Class HttpServiceProviderTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Http\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HttpServiceProviderTest extends TestCase
{
    #[TestWith(['', 'ko'])]
    #[TestWith(['/cms', 'en'])]
    public function test_route_locale_keeps_plugin_assets_at_the_installation_root(string $base, string $locale): void
    {
        $previous = Container::getInstance();

        try {
            $app = new Application;
            $app->instance('config', new Repository([
                'xe' => ['lang' => ['locale_type' => 'route', 'locales' => ['ko', 'en']]],
            ]));
            $app->instance('cookie', new CookieJar);
            $app->instance('translator', new Translator(new ArrayLoader, 'en'));
            $app->instance('request', Request::create('/'));
            $app->register(HttpServiceProvider::class);
            $root = 'https://example.test'.$base;
            $request = Request::create($root.'/'.$locale.'/board', server: [
                'SCRIPT_NAME' => $base.'/index.php',
                'SCRIPT_FILENAME' => '/var/www/index.php',
            ]);
            $url = new UrlGenerator(new RouteCollection, $request);
            $app->instance('url', $url);
            $app->instance('request', $request);

            self::assertSame($root.'/plugins/board/assets/img/share.svg', $url->to('plugins/board/assets/img/share.svg'));
            self::assertSame($root.'/plugins/comment/assets/js/service.js?v=1', $url->to('/plugins/comment/assets/js/service.js?v=1'));
            self::assertSame($root.'/'.$locale.'/plugins/board?page=3', $url->to('/plugins/board?page=3'));
            self::assertSame($root.'/'.$locale.'/board', $url->to('/board'));
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_rebind_sets_locale_cookie_security_flags(): void
    {
        $previous = Container::getInstance();

        try {
            $app = new Application;
            $cookies = new CookieJar;
            $app->instance('cookie', $cookies);
            $app->instance('config', new Repository([
                'xe' => [
                    'lang' => [
                        'locales' => [
                            'en',
                            'ko',
                        ],
                    ],
                ],
            ]));

            $app->instance('translator', new Translator(new ArrayLoader, 'en'));
            $app->instance('request', Request::create('/'));
            $app->register(HttpServiceProvider::class);

            $app->instance('request', Request::create(
                'https://example.test/?_l=ko',
                cookies: ['locale' => 'en'],
            ));

            $secure = $cookies->queued('locale');

            self::assertNotNull($secure);
            self::assertSame('ko', $secure->getValue());
            self::assertSame('ko', $app->getLocale());
            self::assertTrue($secure->isHttpOnly());
            self::assertTrue($secure->isSecure());

            $app->instance('request', Request::create(
                'http://example.test/',
                cookies: ['locale' => 'en'],
            ));

            $plain = $cookies->queued('locale');

            self::assertNotNull($plain);
            self::assertSame('en', $plain->getValue());
            self::assertSame('en', $app->getLocale());
            self::assertTrue($plain->isHttpOnly());
            self::assertFalse($plain->isSecure());
        } finally {
            Container::setInstance($previous);
        }
    }
}
