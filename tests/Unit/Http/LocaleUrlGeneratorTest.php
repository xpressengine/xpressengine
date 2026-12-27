<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Middleware\ShareLocalizeSession;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\TestCase;
use Xpressengine\Translation\LocaleSessionHandoff;
use Xpressengine\Translation\LocaleUrlGenerator;

final class LocaleUrlGeneratorTest extends TestCase
{
    private Repository $config;

    private LocaleUrlGenerator $urls;

    private Container $previous;

    public function test_switch_preserves_directory_encoded_path_and_filters_but_replaces_reserved_parameters(): void
    {
        $request = $this->request('https://ko.test/xe/a%20b/?tag[]=a&page=2&_s=old&_l=ko');
        self::assertSame(
            'https://ko.test/xe/a%20b/?tag%5B0%5D=a&page=3&_l=en',
            $this->urls->switchUrl('en', $request, ['page' => 3, '_s' => 'bad', '_l' => 'bad']),
        );

        $this->config->set('xe.lang.locale_type', 'route');
        self::assertSame('https://ko.test/xe/en/a%20b/?tag%5B0%5D=a&page=2', $this->urls->seo('en', $request));
        self::assertSame('https://ko.test/xe/en/ko/page', $this->urls->seo('en', $request, '/xe/ko/ko/page?_s=bad'));
        self::assertSame('https://ko.test/xe/ko', $this->urls->seo('ko', $request, '/'));
        self::assertSame('https://ko.test/xe/en/news', $this->urls->seo('en', $request, '/news'));

        $this->config->set('xe.lang.locale_type', 'domain');
        self::assertSame('https://en.test:8443/xe/a%20b/?tag%5B0%5D=a&page=2', $this->urls->seo('en', $request));
        self::assertNull($this->urls->switchUrl('ja', $request));
        $this->config->set('xe.lang.locale_domains.en', 'en.test@other.test');
        self::assertNull($this->urls->seo('en', $request));
    }

    public function test_handoff_requires_both_browser_sessions_and_consumes_the_destination_challenge(): void
    {
        $this->config->set('xe.lang.locale_type', 'domain');
        $handler = new ArraySessionHandler(30);
        $source = new Store('session', $handler);
        $target = new Store('session', $handler);
        $other = new Store('session', $handler);

        foreach ([$source, $target, $other] as $session) {
            $session->start();
        }
        $source->put('member', 'alice');
        $target->put('destination_only', true);
        $request = $this->request('https://ko.test/xe/news?page=2&_s=stale');
        $request->setLaravelSession($source);
        $clean = 'https://en.test:8443/xe/news?page=2';
        self::assertSame($clean, $this->urls->seo('en', $request));
        $link = $this->urls->switchUrl('en', $request);
        self::assertStringStartsWith($clean.'&_s=', $link);
        self::assertStringNotContainsString($source->getId(), $link);
        $original = $target->getId();
        $approval = $this->redirect($link, $target);
        self::assertSame($original, $target->getId());
        self::assertStringStartsWith('https://ko.test/xe/news?page=2&_s=', $approval);
        self::assertSame('https://ko.test/xe/news?page=2', $this->redirect($approval, $other));
        $grant = $this->redirect($approval, $source);
        $source->save();
        self::assertSame($clean, $this->redirect($grant, $other));
        self::assertNull($other->get('member'));
        self::assertSame($clean, $this->redirect($grant, $target));
        self::assertSame('alice', $target->get('member'));
        self::assertFalse($target->has('destination_only'));

        $replay = new Store('session', $handler, $original);
        $replay->start();
        self::assertSame($clean, $this->redirect($grant, $replay));
        self::assertSame($original, $replay->getId());
    }

    public function test_untrusted_hosts_and_malformed_tickets_never_replace_a_session(): void
    {
        $this->config->set('xe.lang.locale_type', 'domain');
        $session = new Store('session', new ArraySessionHandler(30));
        $session->start();
        $session->put('member', 'alice');
        $id = $session->getId();

        foreach (['https://other.test', 'http://ko.test', 'https://en.test:8443'] as $origin) {
            $request = $this->request($origin.'/xe/page');
            $request->setLaravelSession($session);
            self::assertStringNotContainsString('_s=', $this->urls->switchUrl('en', $request));
        }
        $clean = 'https://ko.test/xe/page?page=2';

        foreach (['&_s=broken', '&_s[]=broken', '&_s='] as $invalid) {
            self::assertSame($clean, $this->redirect($clean.$invalid, $session));
        }
        self::assertSame($id, $session->getId());
        self::assertSame('alice', $session->get('member'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->config = new Repository(['xe' => ['lang' => [
            'locales' => ['ko', 'en'],
            'locale_domains' => ['ko' => 'ko.test', 'en' => 'en.test:8443'],
        ]]]);
        $this->urls = new LocaleUrlGenerator($this->config);
        $this->previous = Container::getInstance();
        $container = new Container;
        $container->instance(LocaleSessionHandoff::class, new LocaleSessionHandoff($this->config, new Encrypter(random_bytes(16))));
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previous);
        parent::tearDown();
    }

    private function redirect(string $url, Store $session): string
    {
        $request = $this->request($url);
        $request->setLaravelSession($session);
        $response = (new ShareLocalizeSession)->handle($request, static fn () => self::fail('Expected ticket cleanup'));
        self::assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        self::assertStringNotContainsString('_s=', $request->fullUrl());

        return $response->getTargetUrl();
    }

    private function request(string $url): Request
    {
        return Request::create($url, server: ['SCRIPT_NAME' => '/xe/index.php', 'SCRIPT_FILENAME' => '/public/xe/index.php']);
    }
}
