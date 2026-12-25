<?php

/**
 * Class PresenterProvidersTest
 *
 * @category    Presenter
 * @package     Xpressengine\Tests\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Presenter;

use App\Facades\XeSite;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Foundation\Application;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Html\Tags\Title;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Presenter\Providers\PresenterInterceptServiceProvider;
use Xpressengine\Presenter\Providers\PresenterServiceProvider;
use Xpressengine\Presenter\Redirector;
use Xpressengine\Site\SiteHandler;

/**
 * Class PresenterProvidersTest
 *
 * @category    Presenter
 * @package     Xpressengine\Tests\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PresenterProvidersTest extends TestCase
{
    public function test_register_binds_presenter_related_providers(): void
    {
        $app = new Application(dirname(__DIR__, 3));

        $provider = new PresenterServiceProvider($app);
        $provider->register();

        self::assertTrue($app->bound(Presenter::class));
        self::assertTrue($app->bound('xe.presenter'));
        self::assertTrue($app->bound(FrontendHandler::class));
        self::assertTrue($app->bound('xe.frontend'));
        self::assertTrue($app->bound(Redirector::class));
        self::assertTrue($app->bound('xe.redirect'));
    }

    public function test_page_title_falls_back_to_site_title(): void
    {
        $previousFacadeApp = Facade::getFacadeApplication();
        $previousTitle = Title::output();
        $app = new Application(dirname(__DIR__, 3));
        $app->instance('request', Request::create('/order-id/complete'));

        $site = $this->createStub(SiteHandler::class);
        $site->method('getSiteConfig')
            ->willReturn(new ConfigEntity(['vars' => '{"site_title":"Store"}']));
        $app->instance(\Xpressengine\Site\SiteHandler::class, $site);
        Facade::setFacadeApplication($app);
        XeSite::clearResolvedInstance(\Xpressengine\Site\SiteHandler::class);

        try {
            $frontend = new FrontendHandler(['title' => Title::class]);
            $provider = new PresenterInterceptServiceProvider($app);
            $loadTitle = new ReflectionMethod($provider, 'loadTitle');

            $frontend->title('결제 완료');
            $loadTitle->invoke($provider, $frontend);

            self::assertSame('결제 완료', $frontend->output('title'));

            $frontend->title(' ');
            $loadTitle->invoke($provider, $frontend);

            self::assertSame('Store', $frontend->output('title'));
        } finally {
            Title::init($previousTitle);
            XeSite::clearResolvedInstance(\Xpressengine\Site\SiteHandler::class);
            Facade::setFacadeApplication($previousFacadeApp);
        }
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);
    }
}
