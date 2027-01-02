<?php

/**
 * Class CaptchaVerificationRuleTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Captcha;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request as HttpRequest;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Providers\CaptchaValidationRuleProvider;
use Xpressengine\Captcha\Rules\CaptchaVerificationRule;
use Xpressengine\Http\Request;
use Xpressengine\Translation\Translator as TranslationTranslator;
use Xpressengine\User\Parts\CaptchaPart;

/**
 * Class CaptchaVerificationRuleTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CaptchaVerificationRuleTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private Container $app;

    private Container $previous;

    private $previousFacadeApp;

    public function test_registration_maps_transport_error_to_logic(): void
    {
        $captcha = m::mock(CaptchaManager::class);
        $captcha->shouldReceive('available')
            ->once()
            ->andReturn(true);
        $captcha->shouldReceive('verify')
            ->once()
            ->with(null)
            ->andThrow(new ConnectException(
                'Offline',
                new HttpRequest(
                    'GET',
                    'https://captcha.example.test',
                ),
            ));
        $this->app->instance(CaptchaManager::class, $captcha);

        try {
            (new CaptchaPart(Request::create('/register', 'POST')))->validate();

            self::fail('Registration accepted an unverifiable CAPTCHA.');
        } catch (ValidationException $error) {
            self::assertSame(
                [
                    '__logic' => [
                        'xe::msgFailToPassCAPTCHA',
                    ],
                ],
                $error->errors(),
            );
        }
    }

    public function test_unavailable_driver_rejects_registration(): void
    {
        $captcha = m::mock(CaptchaManager::class);
        $captcha->shouldReceive('available')->once()->with(null)->andReturn(false);
        $captcha->shouldNotReceive('verify');
        $this->app->instance(CaptchaManager::class, $captcha);

        $this->expectException(ValidationException::class);
        (new CaptchaPart(Request::create('/register', 'POST')))->validate();
    }

    public function test_legacy_disable_flag_cannot_skip_checks(): void
    {
        $this->app->make('config')->set('captcha.disable', true);

        $captcha = m::mock(CaptchaManager::class);
        $captcha->shouldReceive('available')->twice()->with(null)->andReturn(true);
        $captcha->shouldReceive('verify')
            ->twice()
            ->with(null)
            ->andReturn(false);
        $this->app->instance(CaptchaManager::class, $captcha);
        $factory = $this->app->make('validator');

        (new CaptchaValidationRuleProvider($this->app))->boot();

        self::assertTrue($factory->make(
            [],
            [
                '__logic' => [
                    CaptchaVerificationRule::make(),
                ],
            ],
        )->fails());
        self::assertTrue($factory->make([], ['__logic' => 'xe_captcha'])->fails());
    }

    public function test_selected_driver_checks_missing_fields(): void
    {
        $captcha = m::mock(CaptchaManager::class);
        $captcha->shouldReceive('available')->twice()->with('google')->andReturn(true);
        $captcha->shouldReceive('verify')
            ->twice()
            ->with('google')
            ->andReturn(false);
        $this->app->instance(CaptchaManager::class, $captcha);
        $factory = $this->app->make('validator');

        (new CaptchaValidationRuleProvider($this->app))->boot();

        self::assertTrue($factory->make(
            [],
            [
                '__logic' => [
                    CaptchaVerificationRule::make('google'),
                ],
            ],
        )->fails());
        self::assertTrue($factory->make([], ['__logic' => 'xe_captcha:google'])->fails());
    }

    public function test_debug_rejects_signup_on_transport_error(): void
    {
        $this->app->make('config')->set('app.debug', true);

        $captcha = m::mock(CaptchaManager::class);
        $captcha->shouldReceive('available')
            ->once()
            ->andReturn(true);
        $captcha->shouldReceive('verify')
            ->once()
            ->with(null)
            ->andThrow(new ConnectException(
                'Offline',
                new HttpRequest(
                    'GET',
                    'https://captcha.example.test',
                ),
            ));
        $this->app->instance(CaptchaManager::class, $captcha);

        $this->expectException(ValidationException::class);

        (new CaptchaPart(Request::create('/register', 'POST')))->validate();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->previous = Container::getInstance();
        $this->previousFacadeApp = Facade::getFacadeApplication();
        $this->app = new Container;
        Container::setInstance($this->app);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        $this->app->instance(
            'config',
            new Repository([
                'app' => [
                    'debug' => false,
                ],
            ]),
        );

        $this->app->alias('config', ConfigRepository::class);

        $translator = new Translator(new ArrayLoader, 'en');
        $this->app->instance(TranslationTranslator::class, $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));
        $this->app->alias('validator', ValidationFactory::class);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previousFacadeApp);
        Container::setInstance($this->previous);

        parent::tearDown();
    }
}
