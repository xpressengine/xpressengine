<?php

namespace Tests\Unit;

use App\Http\LocalRedirect;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\TestCase;

final class LocalRedirectTest extends TestCase
{
    public function test_only_local_paths_and_matching_origins_survive(): void
    {
        $request = Request::create('https://site.example/login');

        foreach (['//other.example', '/\\other.example', "/\t/other.example", 'https://site.example@other.example',
            'https://site.example:81', 'http://site.example/', 'javascript:alert(1)', ['invalid']] as $url) {
            self::assertNull(LocalRedirect::validate($request, $url));
        }

        $target = 'https://site.example/settings?tab=users#top';
        self::assertSame($target, LocalRedirect::validate($request, '/settings?tab=users#top'));
        self::assertSame($target, LocalRedirect::validate($request, $target));
    }

    public function test_confirmation_consumes_and_rechecks_the_stored_destination(): void
    {
        $request = Request::create('https://site.example/admin');
        $request->setLaravelSession(new Store('test', new ArraySessionHandler(10)));
        $request->session()->put('url.intended', 'https://other.example/');
        self::assertSame('/settings', LocalRedirect::intended($request, '/settings', '/profile'));
        self::assertSame('https://site.example/profile', LocalRedirect::intended($request, '/settings', '/profile'));
        self::assertSame('/settings', LocalRedirect::intended($request, '/settings', '//other.example'));
    }
}
