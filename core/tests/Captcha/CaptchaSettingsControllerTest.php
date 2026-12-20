<?php

/**
 * Class CaptchaSettingsControllerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Captcha;

use App\Facades\XeCaptcha;
use App\Facades\XeSite;
use App\Http\Controllers\CaptchaSettingsController;
use DOMDocument;
use DOMElement;
use DOMNodeList;
use DOMXPath;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Foundation\Application;
use Illuminate\Routing\RoutingServiceProvider;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use Illuminate\View\ViewServiceProvider;
use Mews\Captcha\Captcha as ImageCaptcha;
use Mews\Captcha\CaptchaServiceProvider as ImageCaptchaServiceProvider;
use Mockery as m;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Contracts\CaptchaDriver;
use Xpressengine\Captcha\Exceptions\InvalidDriverException;
use Xpressengine\Captcha\Facades\Captcha;
use Xpressengine\Captcha\Providers\CaptchaRuntimeServiceProvider;
use Xpressengine\Captcha\Services\CaptchaSettingsService;
use Xpressengine\Captcha\Stores\CaptchaPersistedConfigStore;
use Xpressengine\Captcha\UIObjects\Captcha as CaptchaObject;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\ConfigRepository;
use Xpressengine\Http\Request;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Translation\Translator as TranslationTranslator;
use Xpressengine\User\Parts\CaptchaPart;

/**
 * Class CaptchaSettingsControllerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class CaptchaSettingsControllerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private Application $app;

    private CaptchaSettingsService $settings;

    private Container $previous;

    private $previousFacadeApp;

    private array $stored = [];

    private string $compiled;

    private $previousAliasLoader;

    public function testLocalDriverUsesSessionUntilImageIsRefreshedViaApi(): void
    {
        $this->app->make('config')->set('captcha.apis.local', ['config' => 'flat', 'input' => 'solution']);
        $request = Request::create('/', 'POST', ['solution' => 'typed', 'key' => '']);
        $this->app->instance('request', $request);
        /** @var ImageCaptcha&MockInterface $images */
        $images = m::mock(ImageCaptcha::class);
        $images->shouldReceive('check')->once()->with('typed')->andReturn(false);
        $images->shouldReceive('check_api')->once()->with('typed', 'refreshed-key', 'flat')->andReturn(true);
        $this->app->instance('captcha', $images);

        self::assertFalse(Captcha::verify('local'));
        $request->merge(['key' => 'refreshed-key']);

        self::assertTrue(Captcha::verify('local'));
    }

    public function testUnknownDriverErrorIncludesRuntimeExtensions(): void
    {
        $manager = $this->app->make(CaptchaManager::class);
        $manager->extend('site_challenge', static fn () => m::mock(CaptchaDriver::class));
        $this->expectException(InvalidDriverException::class);
        $this->expectExceptionMessage('site_challenge');
        $manager->setDefaultDriver('unknown');
    }

    public function testLocalRoutesAcceptImagePresetsButNotApplicationConfiguration(): void
    {
        $this->app->register(CaptchaRuntimeServiceProvider::class);
        $this->app->register(ImageCaptchaServiceProvider::class);
        $this->app->boot();
        $routes = $this->app->make('router')->getRoutes();

        foreach (['/captcha/', '/captcha/api/'] as $prefix) {
            $route = $routes->match(Request::create($prefix.'flat'));

            self::assertSame('flat', $route->parameter('config'));
            self::assertFalse($route->matches(Request::create($prefix.'xe')));
            self::assertFalse($route->matches(Request::create($prefix.'xe.apis.google')));
        }
    }

    public function testRegistrationRendersConfiguredChallengeWithoutEscapingMarkup(): void
    {
        $this->app->make('config')->set('captcha.apis.google', ['siteKey' => 'public', 'secretKey' => 'private']);
        /** @var FrontendHandler&MockInterface $frontend */
        $frontend = m::mock(FrontendHandler::class);
        $frontend->shouldReceive('js->appendTo->load');
        $this->app->instance(FrontendHandler::class, $frontend);
        /** @var PluginRegister&MockInterface $registry */
        $registry = m::mock(PluginRegister::class);
        $registry->shouldReceive('get')->with(CaptchaObject::getId())->andReturn(CaptchaObject::class);
        $this->app->instance(PluginRegister::class, $registry);

        self::assertSame(XeCaptcha::getFacadeRoot(), Captcha::getFacadeRoot());
        $html = (new CaptchaPart($this->app->make('request')))->render()->toHtml();

        self::assertStringContainsString('<div class="g-recaptcha" data-sitekey="public">', $html);
        self::assertStringNotContainsString('private', $html);
    }

    public function testLocalSettingsAreAppliedAtBootAndPreserveOtherCredentials(): void
    {
        $store = $this->app->make(CaptchaPersistedConfigStore::class);
        $store->persistCaptchaConfig([
            'driver' => 'google',
            'apis' => ['google' => ['secretKey' => 'stored'], 0 => ['bad'], 'bad' => true],
        ]);

        self::assertSame(['google' => ['secretKey' => 'stored']], $store->loadDriverConfigs());
        $payload = $store->loadCaptchaConfig();
        $payload['driver'] = 'local';
        $payload['apis']['local'] = ['config' => 'flat'];
        $store->persistCaptchaConfig($payload);

        self::assertSame('local', $store->loadCaptchaConfig()['driver']);
        self::assertSame(['secretKey' => 'stored'], $store->loadDriverConfigs()['google']);
        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        self::assertSame('local', $this->settings->driverNames()[0]);
        self::assertTrue($this->settings->configuredSecrets()['google']['secretKey']);
        self::assertSame(['config' => 'flat', 'input' => 'captcha'], $this->settings->config()['apis']['local']);

        (new CaptchaSettingsController)->update(Request::create('/settings/captcha', 'POST', [
            'driver' => 'local',
            'apis' => ['local' => ['config' => 'inverse', 'input' => 'solution']],
        ]), $this->settings);

        self::assertSame(['config' => 'inverse', 'input' => 'solution'], $store->loadDriverConfigs()['local']);
        self::assertSame('stored', $store->loadDriverConfigs()['google']['secretKey']);
    }

    public function testInactiveDriverSecretsStayOffTheFormAndSurviveOtherUpdates(): void
    {
        $store = $this->app->make(CaptchaPersistedConfigStore::class);
        $payload = $store->loadCaptchaConfig();
        $payload['apis']['inactive'] = ['apiSecret' => 'stored'];
        $store->persistCaptchaConfig($payload);
        $this->app->make('config')->set('captcha.apis.inactive', ['apiSecret' => 'runtime']);

        self::assertTrue($this->settings->configuredSecrets()['inactive']['apiSecret']);
        self::assertArrayNotHasKey('inactive', $this->settings->config()['apis']);
        self::assertNotContains('inactive', $this->settings->driverNames());

        $this->settings->save(['apis' => ['google' => ['secretKey' => 'rotated']]]);
        $this->settings->save(['apis' => ['google' => ['secretKey' => '', 'siteKey' => 'new-site']]]);

        self::assertSame('stored', $store->loadDriverConfigs()['inactive']['apiSecret']);
        self::assertSame('rotated', $store->loadDriverConfigs()['google']['secretKey']);
        self::assertSame('new-site', $store->loadDriverConfigs()['google']['siteKey']);
    }

    public function testSavedSettingsReachFreshDrivers(): void
    {
        /** @var FrontendHandler&MockInterface $frontend */
        $frontend = m::mock(FrontendHandler::class);
        $frontend->shouldReceive('js->appendTo->load');
        $this->app->instance(FrontendHandler::class, $frontend);
        (new CaptchaSettingsController)->update(Request::create('/settings/captcha', 'POST', [
            'driver' => 'google',
            'apis' => [
                'google' => [
                    'siteKey' => 'saved-site',
                    'secretKey' => 'saved-google-secret',
                ],
                'naver' => [
                    'clientId' => 'saved-client',
                    'clientSecret' => 'saved-naver-secret',
                ],
            ],
        ]), $this->settings);

        (new CaptchaRuntimeServiceProvider($this->app))->boot();
        $captcha = new CaptchaManager($this->app);

        self::assertSame('google', $captcha->getDefaultDriver());
        self::assertSame('g-recaptcha-response', $captcha->driver()->getInputName());
        self::assertTrue($captcha->available('google'));
        self::assertStringContainsString('data-sitekey="saved-site"', $captcha->render());
        self::assertTrue($captcha->available('naver'));
    }

    public function testCanonicalSettingsPreserveAndRotateCredentials(): void
    {
        $this->app->make('config')->set('captcha', [
            'driver' => 'google',
            'apis' => [
                'google' => [
                    'siteKey' => null,
                    'secretKey' => null,
                ],
                'naver' => [
                    'clientId' => null,
                    'clientSecret' => null,
                ],
            ],
        ]);
        $configs = $this->app->make(ConfigManager::class);
        $configs->add('captcha', ['driver' => 'google', 'apis' => [
            'google' => [
                'siteKey' => 'persisted-site',
                'secretKey' => 'old-google',
            ],
            'naver' => [
                'clientId' => 'persisted-client',
                'clientSecret' => 'old-naver',
            ],
        ]]);
        (new CaptchaRuntimeServiceProvider($this->app))->boot();
        $controller = new CaptchaSettingsController;
        $controller->update(Request::create('/settings/captcha', 'POST', [
            'driver' => 'google',
            'apis' => [
                'google' => ['secretKey' => ''],
                'naver' => ['clientSecret' => ''],
            ],
        ]), $this->settings);

        self::assertSame('old-google', $configs->getVal('captcha.apis')['google']['secretKey']);
        self::assertSame('old-naver', $configs->getVal('captcha.apis')['naver']['clientSecret']);

        $controller->update(Request::create('/settings/captcha', 'POST', [
            'driver' => 'google',
            'apis' => [
                'google' => ['secretKey' => 'rotated-google'],
                'naver' => ['clientSecret' => 'rotated-naver'],
            ],
        ]), $this->settings);
        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        self::assertArrayNotHasKey('secret', $configs->getVal('captcha.apis')['google']);
        self::assertSame('rotated-google', $configs->getVal('captcha.apis')['google']['secretKey']);
        self::assertArrayNotHasKey('secret', $configs->getVal('captcha.apis')['naver']);
        self::assertSame('rotated-naver', $configs->getVal('captcha.apis')['naver']['clientSecret']);
        self::assertTrue((new CaptchaManager($this->app))->available('google'));
        self::assertTrue((new CaptchaManager($this->app))->available('naver'));
    }

    public function testCustomFieldsUpdateWithoutExposingSecrets(): void
    {
        $captcha = $this->app->make(CaptchaManager::class);
        $captcha->extend('custom', static fn () => m::mock(CaptchaDriver::class));
        $configs = $this->app->make(ConfigManager::class);
        $configs->add('captcha', ['driver' => 'custom', 'apis' => [
            'custom' => [
                'siteKey' => 'stored-custom-site',
                'apiSecret' => 'stored-custom-secret',
                'account' => 'stored-account',
            ],
            'unregistered' => ['secret' => 'unregistered-secret'],
        ]]);
        $this->app->make('session.store')->flash(
            '_old_input',
            ['apis' => ['custom' => ['apiSecret' => 'old-secret-input']]],
        );
        (new CaptchaRuntimeServiceProvider($this->app))->boot();
        $controller = new CaptchaSettingsController;
        $html = $controller->edit($this->settings)->render();

        self::assertStringContainsString('name="apis[custom][account]"', $html);
        self::assertStringContainsString('value="stored-account"', $html);
        $document = new DOMDocument;
        $document->loadHTML($html);
        /** @var DOMNodeList<DOMElement> $secretFields */
        $secretFields = (new DOMXPath($document))->query('//input[@name="apis[custom][apiSecret]"]');

        self::assertSame(1, $secretFields->length);
        self::assertSame('password', $secretFields->item(0)->getAttribute('type'));
        self::assertSame('', $secretFields->item(0)->getAttribute('value'));
        self::assertStringNotContainsString('stored-custom-secret', $html);
        self::assertStringNotContainsString('old-secret-input', $html);
        self::assertStringNotContainsString('unregistered-secret', $html);
        self::assertStringNotContainsString('apis[unregistered]', $html);

        $controller->update(Request::create('/settings/captcha', 'POST', [
            'driver' => 'custom',
            'apis' => ['custom' => [
                'siteKey' => 'updated-site',
                'apiSecret' => '',
                'account' => 'updated-account',
            ]],
        ]), $this->settings);

        self::assertSame([
            'siteKey' => 'updated-site', 'apiSecret' => 'stored-custom-secret', 'account' => 'updated-account',
        ], $configs->getVal('captcha.apis')['custom']);

        (new CaptchaRuntimeServiceProvider($this->app))->boot();
        $controller->update(Request::create('/settings/captcha', 'POST', [
            'driver' => 'custom', 'apis' => ['custom' => ['apiSecret' => 'rotated-secret']],
        ]), $this->settings);
        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        self::assertSame('rotated-secret', $configs->getVal('captcha.apis')['custom']['apiSecret']);
        self::assertStringNotContainsString('rotated-secret', $controller->edit($this->settings)->render());
    }

    public function testRejectsUnregisteredDriversAndUnconfiguredFields(): void
    {
        $captcha = $this->app->make(CaptchaManager::class);
        $captcha->extend('custom', static fn () => m::mock(CaptchaDriver::class));
        $configs = $this->app->make(ConfigManager::class);
        $configs->add('captcha', [
            'driver' => 'custom',
            'apis' => ['custom' => ['apiSecret' => 'original-secret']],
        ]);
        $before = $configs->get('captcha')->getPureAll();
        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        foreach ([
            ['unregistered' => ['secret' => 'injected']],
            ['custom' => ['unconfigured' => 'injected']],
            ['custom' => ['apiSecret' => ['injected']]],
            ['local' => ['config' => 'unknown-preset']],
            ['local' => ['config' => 'xe']],
            ['local' => ['input' => 'key']],
        ] as $apis) {
            try {
                (new CaptchaSettingsController)->update(Request::create(
                    '/settings/captcha',
                    'POST',
                    [
                        'driver' => 'custom',
                        'apis' => $apis,
                    ],
                ), $this->settings);
                self::fail('Unsupported CAPTCHA settings were accepted.');
            } catch (ValidationException $error) {
                self::assertNotEmpty($error->errors());
            }
            self::assertSame($before, $configs->get('captcha')->getPureAll());
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = Container::getInstance();
        $this->previousFacadeApp = Facade::getFacadeApplication();
        $this->app = new Application(dirname(__DIR__, 3));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->previousAliasLoader = AliasLoader::getInstance()->getAliases();
        AliasLoader::getInstance(['XeSite' => XeSite::class])->register();
        $this->compiled = sys_get_temp_dir().'/xe-captcha-views-'.bin2hex(random_bytes(8));
        mkdir($this->compiled);
        $this->app->instance('config', new Repository([
            'app' => [
                'debug' => false,
                'url' => 'https://captcha.example.test',
            ],
            'view' => [
                'paths' => [dirname(__DIR__, 3).'/resources/views'],
                'compiled' => $this->compiled,
            ],
            'captcha' => ['driver' => 'google', 'apis' => [
                'google' => [
                    'siteKey' => null,
                    'secretKey' => null,
                ],
                'naver' => [
                    'clientId' => null,
                    'clientSecret' => null,
                ],
                'local' => ['config' => 'default', 'input' => 'captcha'],
            ]],
        ]));
        $this->app->instance('files', new Filesystem);
        $translator = new Translator(new ArrayLoader, 'en');
        $this->app->instance(TranslationTranslator::class, $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));
        $this->app->alias('validator', ValidationFactory::class);
        $this->app->instance('session.store', new Store('captcha-test', new ArraySessionHandler(120)));
        $this->app->instance('session', $this->app->make('session.store'));
        $request = Request::create('https://captcha.example.test/settings/captcha');
        $request->setLaravelSession($this->app->make('session.store'));
        $this->app->instance('request', $request);
        $this->app->register(RoutingServiceProvider::class);
        $this->app->make('router')->post('settings/captcha', static fn () => '')->name('settings.captcha.update');
        $this->app->make('router')->getRoutes()->refreshNameLookups();
        $this->app->register(ViewServiceProvider::class);
        $site = m::mock();
        $site->shouldReceive('getCurrentSiteKey')->andReturn('default');
        $this->app->instance(SiteHandler::class, $site);
        /** @var ConfigRepository&MockInterface $repository */
        $repository = m::mock(ConfigRepository::class);
        $repository->shouldReceive('find')
            ->andReturnUsing(
                fn ($siteKey, $name) => isset($this->stored[$siteKey][$name]) ? new ConfigEntity($this
                    ->stored[$siteKey][$name]) : null
            );
        $repository->shouldReceive('fetchAncestor')->andReturn([]);
        $repository->shouldReceive('save')->andReturnUsing(function (ConfigEntity $entity) {
            $this->stored[$entity->site_key][$entity->name] = $entity->getAttributes();

            return new ConfigEntity($entity->getAttributes());
        });
        $this->app->instance(ConfigManager::class, new ConfigManager($repository));
        $this->app->alias(ConfigManager::class, 'xe.config');
        $this->app->instance(FrontendHandler::class, m::mock(FrontendHandler::class));
        $this->app->instance(CaptchaManager::class, new CaptchaManager($this->app));
        $this->app->alias(CaptchaManager::class, 'xe.captcha');
        $this->settings = $this->app->make(CaptchaSettingsService::class);
        $presenter = m::mock();
        $presenter->shouldReceive('make')->with(
            'settings.captcha',
            m::type('array'),
        )->andReturnUsing(fn ($view, $data) => $this->app->make('view')->make(
            $view,
            $data,
        ));
        $this->app->instance(Presenter::class, $presenter);
    }

    protected function tearDown(): void
    {
        $this->app->make('files')->deleteDirectory($this->compiled);
        AliasLoader::getInstance()->setAliases($this->previousAliasLoader);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previousFacadeApp);
        Container::setInstance($this->previous);
        parent::tearDown();
    }
}
