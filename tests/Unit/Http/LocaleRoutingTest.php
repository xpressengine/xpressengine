<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Middleware\RedirectLocale;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Cookie\CookieJar;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Xpressengine\Foundation\Application;
use Xpressengine\Http\Providers\HttpServiceProvider;
use Xpressengine\Http\Request;
use Xpressengine\Translation\LocaleUrlGenerator;

final class LocaleRoutingTest extends TestCase
{
    private Container $previous;

    private Application $app;

    private Repository $config;

    private RedirectLocale $redirect;

    public function test_explicit_choice_then_saved_choice_then_optional_browser_then_site_default(): void
    {
        $this->config->set('xe.lang.auto_detect', true);
        self::assertSame('ko', $this->visit('/?_l=ko', 'ja')->getLocale());
        self::assertSame('ja', $this->visit('/?_l[]=en', 'ja')->getLocale());
        self::assertSame('en', $this->visit('/?_l=unknown', 'disabled')->getLocale());
        $this->config->set('xe.lang.auto_detect', false);
        self::assertSame('ko', $this->visit('/')->getLocale());
        self::assertSame('ko', $this->app->getLocale());
    }

    public function test_localized_home_matches_the_home_module_and_preserves_public_url(): void
    {
        $this->config->set('xe.lang.locale_type', 'route');

        foreach (['/en', '/en/'] as $path) {
            $request = $this->visit($path);
            self::assertTrue($request->is('/'));
            self::assertSame('https://example.test/cms/en', $request->url());
            self::assertNull($this->location($request));
        }
    }

    public function test_prefixed_routes_bind_parameters_and_generate_urls_under_the_install_directory(): void
    {
        $this->config->set('xe.lang.locale_type', 'route');
        $request = $this->visit('/en/articles/42', 'ja');
        $routes = new RouteCollection;
        $routes->add((new Route('GET', 'articles/{id}', static fn () => 'article'))->name('article'));
        self::assertSame('42', $routes->match($request)->parameter('id'));
        self::assertSame('https://example.test/cms/en/articles/42', $request->url());
        $this->app->singleton('url', static fn () => new UrlGenerator($routes, $request));
        $url = $this->app->make('url');
        self::assertSame('https://example.test/cms/en/articles/7', $url->route('article', ['id' => 7]));
        self::assertSame('https://example.test/cms/ja/articles', $url->to('/ja/articles'));
        self::assertSame('https://example.test/cms/settings', $url->to('/settings'));
        self::assertSame('/', $this->visit('/ko')->getPathInfo());
        self::assertSame('https://example.test/cms/ko/articles', $url->to('/articles'));
    }

    public function test_legacy_queries_and_unprefixed_pages_redirect_once_without_losing_filters(): void
    {
        $query = '/articles?_l=en&page=2&tag%5B0%5D=a';
        $suffix = '/articles?page=2&tag%5B0%5D=a';
        self::assertNull($this->location($this->visit($query)));
        $this->config->set('xe.lang.locale_type', 'route');
        self::assertSame('https://example.test/cms/en'.$suffix, $this->location($this->visit($query)));
        self::assertSame('https://example.test/cms/ja'.$suffix, $this->location($this->visit($suffix, 'ja')));
        self::assertNull($this->location($this->visit('/ja'.$suffix)));
        $this->config->set('xe.lang.locale_type', 'domain');
        self::assertSame('https://en.example.test/cms'.$suffix, $this->location($this->visit($query)));
        self::assertSame('en', $this->visit('/articles', 'ko', host: 'en.example.test')->getLocale());
    }

    public function test_former_route_prefixes_follow_mode_changes_without_claiming_unrelated_slugs(): void
    {
        $this->config->set('xe.lang.legacy_prefixes', ['en']);
        self::assertSame('https://example.test/cms/news?page=2&_l=en', $this->location($this->visit('/en/news?page=2')));
        self::assertNull($this->location($this->visit('/ja/news')));
        $this->config->set('xe.lang.locale_type', 'domain');
        self::assertSame('https://en.example.test/cms/news?page=2', $this->location($this->visit('/en/news?page=2')));
        self::assertSame('https://ko.example.test/cms/news', $this->location($this->visit('/news', 'ko')));
        self::assertNull($this->location($this->visit('/news', host: 'ko.example.test')));
    }

    public function test_post_signed_and_system_requests_are_not_redirected(): void
    {
        $this->config->set('xe.lang.locale_type', 'route');
        self::assertNull($this->location($this->visit('/articles?_l=en', method: 'POST')));
        self::assertNull($this->location($this->visit('/articles?signature=abc')));
        self::assertNull($this->location($this->visit('/settings/lang')));
        self::assertNull($this->location($this->visit('/api/articles')));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = Container::getInstance();
        $this->app = new Application;
        $this->config = new Repository(['xe' => ['lang' => [
            'locales' => ['ko', 'en', 'ja'],
            'locale_domains' => ['en' => 'en.example.test', 'ko' => 'ko.example.test'],
        ]]]);
        $this->app->instance('config', $this->config);
        $this->app->instance('cookie', new CookieJar);
        $this->app->instance('translator', new Translator(new ArrayLoader, 'en'));
        $this->app->instance('request', Request::create('/'));
        $this->app->register(HttpServiceProvider::class);
        $this->redirect = new RedirectLocale($this->config, new LocaleUrlGenerator($this->config));
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previous);
        parent::tearDown();
    }

    private function visit(string $path, string $cookie = '', string $method = 'GET', string $host = 'example.test'): Request
    {
        $request = Request::create('https://'.$host.'/cms'.$path, $method, cookies: ['locale' => $cookie], server: [
            'SCRIPT_NAME' => '/cms/index.php',
            'SCRIPT_FILENAME' => '/srv/cms/index.php',
            'HTTP_ACCEPT_LANGUAGE' => 'fr, en-US;q=0.9, ja;q=0.5, ko;q=0',
        ]);
        $this->app->instance('request', $request);

        return $request;
    }

    private function location(Request $request): ?string
    {
        return $this->redirect->handle($request, static fn () => new Response)->headers->get('Location');
    }
}
