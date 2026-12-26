<?php

/**
 * Class MobileDetectorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Mobile
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Mobile;

use Detection\MobileDetect;
use Illuminate\Contracts\Cookie\QueueingFactory;
use Illuminate\Http\Request;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Device\Enums\DeviceMode;
use Xpressengine\Mobile\MobileDetector;
use Xpressengine\Mobile\Stores\MobileModeCookieStore;

/**
 * Class MobileDetectorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Mobile
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MobileDetectorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_explicit_choice_overrides_and_updates_cookie(): void
    {
        /** @var QueueingFactory&MockInterface $cookies */
        $cookies = m::mock(QueueingFactory::class);
        $cookies->shouldReceive('queue')
            ->once()
            ->with('mobile', '0', 120);

        $detector = new MobileDetector(
            new MobileDetect(),
            new MobileModeCookieStore($cookies),
        );

        $request = Request::create(
            '/',
            'GET',
            ['_m' => '0'],
            ['mobile' => '1'],
        );

        self::assertSame(DeviceMode::DESKTOP, $detector->detectDeviceMode($request));
    }

    public function test_invalid_choice_keeps_existing_cookie(): void
    {
        /** @var QueueingFactory&MockInterface $cookies */
        $cookies = m::mock(QueueingFactory::class);
        $cookies->shouldNotReceive('queue');
        $detector = new MobileDetector(
            new MobileDetect(),
            new MobileModeCookieStore($cookies),
        );

        self::assertTrue($detector->detect(Request::create(
            '/',
            'GET',
            [
                '_m' => [
                    '1',
                ],
            ],
            ['mobile' => '1'],
        )));
        self::assertFalse($detector->detect(Request::create('/')));
    }

    public function test_forced_detection_uses_current_request(): void
    {
        /** @var QueueingFactory&MockInterface $cookies */
        $cookies = m::mock(QueueingFactory::class);
        $cookies->shouldNotReceive('queue');
        $detector = new MobileDetector(
            new MobileDetect(),
            new MobileModeCookieStore($cookies),
        );

        $mobile = Request::create('/', 'GET', ['_m' => '0']);
        $mobile->headers->set(
            'User-Agent',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148',
        );

        self::assertTrue($detector->detect($mobile, true));

        $desktop = Request::create('/');
        $desktop->headers->set(
            'User-Agent',
            'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
        );

        self::assertFalse($detector->detect($desktop, true));
    }
}
