<?php

/**
 * Class LocalCaptchaTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

declare(strict_types=1);

namespace Xpressengine\Tests\Captcha;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Http\Request;
use Illuminate\View\Factory;
use Illuminate\View\View;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Contracts\LocalCaptchaVerifier;
use Xpressengine\Captcha\Drivers\LocalCaptcha;
use Xpressengine\Captcha\Support\LocalCaptchaVerifier as ImageVerifier;

final class LocalCaptchaTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testManagerUsesConfiguredInputAndPresetForRenderingAndVerification(): void
    {
        $app = new Container;
        $app->instance('config', new Repository(['captcha' => ['xe' => [
            'driver' => 'local',
            'apis' => ['local' => ['input' => 'answer', 'config' => 'flat']],
        ]]]));
        $app->alias('config', ConfigRepository::class);
        $request = Request::create('/', 'POST', ['answer' => 'abc']);
        $app->instance('request', $request);
        /** @var Factory&MockInterface $views */
        $views = m::mock(Factory::class);
        /** @var View&MockInterface $view */
        $view = m::mock(View::class);
        $view->shouldReceive('render')->once()->andReturn('<input name="answer">');
        $views->shouldReceive('make')
            ->once()
            ->with('captcha.local', ['name' => 'answer', 'config' => 'flat'])
            ->andReturn($view);
        $app->instance(ViewFactory::class, $views);
        /** @var LocalCaptchaVerifier&MockInterface $verifier */
        $verifier = m::mock(LocalCaptchaVerifier::class);
        $verifier->shouldReceive('available')->andReturn(true);
        $verifier->shouldReceive('verify')->twice()->with($request, 'answer', 'flat')->andReturn(false, true);
        $app->instance(LocalCaptchaVerifier::class, $verifier);

        $manager = new CaptchaManager($app);

        self::assertSame('<input name="answer">', $manager->render());
        self::assertSame('answer', $manager->driver()->getInputName());
        self::assertFalse($manager->verify());
        self::assertTrue($manager->verify('local'));
    }

    public function testUnavailableDriverDoesNotRenderAnUnsolvableChallenge(): void
    {
        /** @var LocalCaptchaVerifier&MockInterface $verifier */
        $verifier = m::mock(LocalCaptchaVerifier::class);
        $verifier->shouldReceive('available')->andReturn(false);
        $verifier->shouldReceive('verify')->andReturn(false);
        $driver = new LocalCaptcha(new Request, m::mock(Factory::class), verifier: $verifier);

        self::assertFalse($driver->verify());
        self::assertSame('', $driver->render());
    }

    public function testInvalidInputIsRejectedBeforeAnySessionOrCacheOperation(): void
    {
        $verifier = new ImageVerifier;

        foreach ([[], ['captcha' => ['bad']], ['captcha' => ' '], ['captcha' => 'abc', 'key' => ['bad']]] as $values) {
            self::assertFalse($verifier->verify(Request::create('/', 'POST', $values), 'captcha', 'default'));
        }
        $request = Request::create('/', 'POST', ['captcha' => 'abc', 'key' => 'key']);

        self::assertFalse($verifier->verify($request, 'captcha', 'xe'));
    }
}
