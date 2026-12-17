<?php

namespace Xpressengine\Tests\Mobile;

use Illuminate\Contracts\Cookie\QueueingFactory;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Device\Enums\DeviceMode;
use Xpressengine\Mobile\MobileDetector;

class MobileDetectorTest extends TestCase
{
    protected function tearDown(): void
    {
        m::close();
    }

    public function testExplicitSelectionOverridesCookieAndPersists(): void
    {
        $cookies = m::mock(QueueingFactory::class);
        $cookies->shouldReceive('queue')->once()->with('mobile', '0', 120);
        $detector = new MobileDetector(new Agent, $cookies);
        $request = Request::create('/', 'GET', ['_m' => '0'], ['mobile' => '1']);
        self::assertSame(DeviceMode::DESKTOP, $detector->detectDeviceMode($request));
    }

    public function testInvalidSelectionFallsBackToCookieWithoutQueuing(): void
    {
        $cookies = m::mock(QueueingFactory::class);
        $cookies->shouldNotReceive('queue');
        $detector = new MobileDetector(new Agent, $cookies);
        self::assertTrue($detector->detect(Request::create('/', 'GET', ['_m' => ['1']], ['mobile' => '1'])));
        self::assertFalse($detector->detect(Request::create('/')));
    }

    public function testForcedAgentDetectionUsesEachCurrentRequest(): void
    {
        $cookies = m::mock(QueueingFactory::class);
        $cookies->shouldNotReceive('queue');
        $detector = new MobileDetector(new Agent, $cookies);
        $mobile = Request::create('/', 'GET', ['_m' => '0']);
        $mobile->headers->set('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148');
        self::assertTrue($detector->detect($mobile, true));
        $desktop = Request::create('/');
        $desktop->headers->set('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36');
        self::assertFalse($detector->detect($desktop, true));
    }
}
