<?php

namespace Tests\Feature;

use App\Http\Middleware\ShareLocalizeSession;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Tests\TestCase;

final class ShareLocalizeSessionTest extends TestCase
{
    public function test_only_the_initiating_browser_can_redeem_a_transfer_once(): void
    {
        config([
            'xe.lang.locale_type' => 'domain',
            'xe.lang.locale_domains' => ['en' => 'en.example', 'ko' => 'ko.example'],
            'cache.default' => 'array',
        ]);
        $sessions = new ArraySessionHandler(10);
        $source = new Store('source', $sessions);
        $source->put('language-preference', 'ko');
        $source->save();
        $recipient = new Store('recipient', $sessions);
        $other = new Store('other', $sessions);
        $origin = Request::create('https://en.example/');
        $origin->setLaravelSession($source);
        $target = 'https://ko.example/page?tab=1';
        $link = $target.'&_s='.urlencode(ShareLocalizeSession::invitation($origin, 'ko.example'));

        $challenge = $this->visit($link, $recipient);
        $callback = $this->visit($challenge, $source);
        $this->visit($callback, $other);
        self::assertNull($other->get('language-preference'));
        $this->visit($callback, $recipient);
        self::assertNull($recipient->get('language-preference'));

        $challenge = $this->visit($link, $recipient);
        $callback = $this->visit($challenge, $source);
        self::assertSame($target, $this->visit($callback, $recipient));
        self::assertSame('ko', $recipient->get('language-preference'));
    }

    private function visit(string $url, Store $session): string
    {
        $request = Request::create($url);
        $request->setLaravelSession($session);

        return (new ShareLocalizeSession)->handle($request, static fn () => self::fail('Expected redirect'))
            ->getTargetUrl();
    }
}
