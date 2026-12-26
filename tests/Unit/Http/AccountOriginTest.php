<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Middleware\AccountOrigin;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;

final class AccountOriginTest extends TestCase
{
    public function test_account_links_use_registered_site_including_port_and_directory(): void
    {
        $previous = Container::getInstance();
        $container = new Container;
        $routes = new RouteCollection;
        $names = ['auth.confirm', 'auth.password', 'auth.approve_email'];

        foreach ($names as $name) {
            $routes->add((new Route('GET', '/'.$name, static fn () => null))->name($name));
        }
        $request = Request::create('https://unknown.test/');
        $container->instance('url', new UrlGenerator($routes, $request));
        $sites = $this->createStub(SiteHandler::class);
        $sites->method('getCurrentSite')->willReturn(new Site(['host' => 'members.test:8443/xe']));
        $origin = new AccountOrigin($sites, new Repository(['app' => ['url' => 'https://default.test']]));
        Container::setInstance($container);

        try {
            foreach ($names as $name) {
                self::assertSame('https://members.test:8443/xe/'.$name.'?key=value', $origin->route($name, ['key' => 'value']));
            }
            $valid = Request::create('https://members.test:8443/xe/auth', server: [
                'SCRIPT_NAME' => '/xe/index.php',
                'SCRIPT_FILENAME' => '/var/www/xe/index.php',
            ]);
            self::assertSame($valid, $origin->handle($valid, static fn ($input) => $input));
            $this->expectException(NotFoundHttpException::class);
            $origin->handle($request, static fn () => self::fail('Unknown origin accepted'));
        } finally {
            Container::setInstance($previous);
        }
    }
}
