<?php

/**
 * Class CaptchaSettingsControllerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Captcha
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Captcha;

use App\Facades\XeCaptcha;
use App\Facades\XeSite;
use App\Http\Controllers\CaptchaSettingsController;
use App\Http\Requests\UpdateCaptchaSettingsRequest;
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
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CaptchaSettingsControllerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private Application $app;

    private CaptchaSettingsService $settings;

    private Container $previous;

    private $previousFacadeApp;

    private array $stored = [];

    private string $compiled;

    private $previousAliasLoader;

    public function test_driver_error_lists_runtime_extensions(): void
    {
        $manager = $this->app->make(CaptchaManager::class);
        $manager->extend('site_challenge', static fn () => m::mock(CaptchaDriver::class));

        $this->expectException(InvalidDriverException::class);
        $this->expectExceptionMessage('site_challenge');

        $manager->setDefaultDriver('unknown');
    }

    public function test_registration_renders_raw_challenge_markup(): void
    {
        $this->app->make('config')->set(
            'captcha.apis.google',
            [
                'siteKey' => 'public',
                'secretKey' => 'private',
            ],
        );

        /** @var FrontendHandler&MockInterface $frontend */
        $frontend = m::mock(FrontendHandler::class);
        $frontend->shouldReceive('js->appendTo->load');
        $this->app->instance(FrontendHandler::class, $frontend);

        /** @var PluginRegister&MockInterface $registry */
        $registry = m::mock(PluginRegister::class);
        $registry->shouldReceive('get')
            ->with(CaptchaObject::getId())
            ->andReturn(CaptchaObject::class);
        $this->app->instance(PluginRegister::class, $registry);

        self::assertSame(XeCaptcha::getFacadeRoot(), Captcha::getFacadeRoot());

        $html = (new CaptchaPart($this->app->make('request')))->render()
            ->toHtml();

        self::assertStringContainsString(
            '<div class="g-recaptcha" data-sitekey="public">',
            $html,
        );
        self::assertStringNotContainsString('private', $html);
    }

    public function test_removed_driver_keeps_credentials(): void
    {
        $store = $this->app->make(CaptchaPersistedConfigStore::class);

        $store->persistCaptchaConfig([
            'driver' => 'google',
            'apis' => [
                'google' => [
                    'secretKey' => 'stored',
                ],
                0 => [
                    'bad',
                ],
                'bad' => true,
            ],
        ]);

        self::assertSame(
            [
                'google' => [
                    'secretKey' => 'stored',
                ],
            ],
            $store->loadDriverConfigs(),
        );

        $payload = $store->loadCaptchaConfig();
        $payload['driver'] = 'local';
        $payload['apis']['local'] = ['config' => 'flat'];
        $store->persistCaptchaConfig($payload);

        self::assertSame('local', $store->loadCaptchaConfig()['driver']);
        self::assertSame(['secretKey' => 'stored'], $store->loadDriverConfigs()['google']);

        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        self::assertNotContains('local', $this->settings->driverNames());
        self::assertArrayNotHasKey('local', $this->settings->config()['apis']);
        self::assertTrue($this->settings->configuredSecrets()['google']['secretKey']);
    }

    public function test_inactive_secrets_stay_hidden_and_unchanged(): void
    {
        $store = $this->app->make(CaptchaPersistedConfigStore::class);
        $payload = $store->loadCaptchaConfig();
        $payload['apis']['inactive'] = ['apiSecret' => 'stored'];
        $store->persistCaptchaConfig($payload);

        $this->app->make('config')
            ->set('captcha.apis.inactive', ['apiSecret' => 'runtime']);

        self::assertTrue($this->settings->configuredSecrets()['inactive']['apiSecret']);
        self::assertArrayNotHasKey('inactive', $this->settings->config()['apis']);
        self::assertNotContains('inactive', $this->settings->driverNames());

        $this->settings->save([
            'apis' => [
                'google' => [
                    'secretKey' => 'rotated',
                ],
            ],
        ]);

        $this->settings->save([
            'apis' => [
                'google' => [
                    'secretKey' => '',
                    'siteKey' => 'new-site',
                ],
            ],
        ]);

        self::assertSame('stored', $store->loadDriverConfigs()['inactive']['apiSecret']);
        self::assertSame('rotated', $store->loadDriverConfigs()['google']['secretKey']);
        self::assertSame('new-site', $store->loadDriverConfigs()['google']['siteKey']);
    }

    public function test_disabling_captcha_cannot_lock_out_login(): void
    {
        $configs = $this->app->make(ConfigManager::class);
        $this->stored['default']['user.register'] = [
            'site_key' => 'default',
            'name' => 'user.register',
            'vars' => '{"useCaptcha":true}',
        ];
        $controller = new CaptchaSettingsController;
        $controller->update($this->settingsRequest(['driver' => 'google']), $this->settings);
        $controller->update($this->settingsRequest(['driver' => null]), $this->settings);
        self::assertSame('google', $configs->get('captcha')->get('driver'));
    }

    public function test_disabling_default_survives_boot_and_preserves_google_credentials(): void
    {
        $controller = new CaptchaSettingsController;
        $controller->update($this->settingsRequest([
            'driver' => 'google',
            'apis' => ['google' => ['siteKey' => 'site', 'secretKey' => 'secret']],
        ]), $this->settings);
        $this->app->make('config')->set('app.debug', true);
        $provider = new CaptchaRuntimeServiceProvider($this->app);
        $provider->boot();

        foreach (['', null] as $empty) {
            $controller->update($this->settingsRequest(['driver' => $empty]), $this->settings);
            $this->app->make('config')->set('captcha.driver', 'google');
            $provider->boot();
            $captcha = new CaptchaManager($this->app);
            self::assertSame('', $this->settings->config()['driver']);
            self::assertFalse($captcha->available());
            self::assertSame('', $captcha->render());
            self::assertFalse($captcha->verify());
            self::assertSame([], $captcha->errors());
            self::assertContains('google', $this->settings->driverNames());
        }

        $controller->update($this->settingsRequest(['driver' => 'google']), $this->settings);
        $provider->boot();
        self::assertSame('google', $this->settings->config()['driver']);
        self::assertSame('secret', $this->settings->config()['apis']['google']['secretKey']);
    }

    public function test_saved_settings_reach_fresh_drivers(): void
    {
        /** @var FrontendHandler&MockInterface $frontend */
        $frontend = m::mock(FrontendHandler::class);
        $frontend->shouldReceive('js->appendTo->load');
        $this->app->instance(FrontendHandler::class, $frontend);

        (new CaptchaSettingsController)->update($this->settingsRequest([
            'driver' => 'google',
            'apis' => [
                'google' => [
                    'siteKey' => 'saved-site',
                    'secretKey' => 'saved-google-secret',
                ],
            ],
        ]), $this->settings);

        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        $captcha = new CaptchaManager($this->app);

        self::assertSame('google', $captcha->getDefaultDriver());
        self::assertSame('g-recaptcha-response', $captcha->driver()->getInputName());
        self::assertTrue($captcha->available('google'));

        $html = $captcha->render();

        self::assertStringContainsString('data-sitekey="saved-site"', $html);
        self::assertStringNotContainsString('saved-google-secret', $html);
    }

    public function test_settings_retain_and_rotate_credentials(): void
    {
        $this->app->make('config')->set(
            'captcha',
            [
                'driver' => 'google',
                'apis' => [
                    'google' => [
                        'siteKey' => null,
                        'secretKey' => null,
                    ],
                ],
            ],
        );

        $configs = $this->app->make(ConfigManager::class);

        $configs->add(
            'captcha',
            [
                'driver' => 'google',
                'apis' => [
                    'google' => [
                        'siteKey' => 'persisted-site',
                        'secretKey' => 'old-google',
                    ],
                ],
            ],
        );

        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        $controller = new CaptchaSettingsController;
        $controller->update($this->settingsRequest([
            'driver' => 'google',
            'apis' => [
                'google' => [
                    'secretKey' => '',
                ],
            ],
        ]), $this->settings);

        self::assertSame(
            'old-google',
            $configs->getVal('captcha.apis')['google']['secretKey'],
        );

        $controller->update($this->settingsRequest([
            'driver' => 'google',
            'apis' => [
                'google' => [
                    'secretKey' => 'rotated-google',
                ],
            ],
        ]), $this->settings);

        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        self::assertArrayNotHasKey('secret', $configs->getVal('captcha.apis')['google']);
        self::assertSame(
            'rotated-google',
            $configs->getVal('captcha.apis')['google']['secretKey'],
        );
        self::assertTrue((new CaptchaManager($this->app))->available('google'));
    }

    public function test_updates_fields_without_revealing_secrets(): void
    {
        $captcha = $this->app->make(CaptchaManager::class);
        $captcha->extend('custom', static fn () => m::mock(CaptchaDriver::class));

        $configs = $this->app->make(ConfigManager::class);

        $configs->add(
            'captcha',
            [
                'driver' => 'custom',
                'apis' => [
                    'custom' => [
                        'siteKey' => 'stored-custom-site',
                        'apiSecret' => 'stored-custom-secret',
                        'account' => 'stored-account',
                    ],
                    'unregistered' => [
                        'secret' => 'unregistered-secret',
                    ],
                ],
            ],
        );

        $this->app->make('session.store')->flash(
            '_old_input',
            [
                'apis' => [
                    'custom' => [
                        'apiSecret' => 'old-secret-input',
                    ],
                ],
            ],
        );

        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        $controller = new CaptchaSettingsController;
        $html = $controller->edit($this->settings)->render();

        self::assertStringContainsString('name="apis[custom][account]"', $html);
        self::assertStringContainsString('value="stored-account"', $html);

        $document = new DOMDocument;
        $document->loadHTML($html);
        /** @var DOMNodeList<DOMElement> $secretFields */
        $secretFields = (new DOMXPath($document))->query(
            '//input[@name="apis[custom][apiSecret]"]',
        );

        self::assertSame(1, $secretFields->length);
        self::assertSame('password', $secretFields->item(0)->getAttribute('type'));
        self::assertSame('', $secretFields->item(0)->getAttribute('value'));
        self::assertStringNotContainsString('stored-custom-secret', $html);
        self::assertStringNotContainsString('old-secret-input', $html);
        self::assertStringNotContainsString('unregistered-secret', $html);
        self::assertStringNotContainsString('apis[unregistered]', $html);

        $controller->update($this->settingsRequest([
            'driver' => 'custom',
            'apis' => [
                'custom' => [
                    'siteKey' => 'updated-site',
                    'apiSecret' => '',
                    'account' => 'updated-account',
                ],
            ],
        ]), $this->settings);

        self::assertSame(
            [
                'siteKey' => 'updated-site',
                'apiSecret' => 'stored-custom-secret',
                'account' => 'updated-account',
            ],
            $configs->getVal('captcha.apis')['custom'],
        );

        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        $controller->update($this->settingsRequest([
            'driver' => 'custom',
            'apis' => [
                'custom' => [
                    'apiSecret' => 'rotated-secret',
                ],
            ],
        ]), $this->settings);

        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        self::assertSame(
            'rotated-secret',
            $configs->getVal('captcha.apis')['custom']['apiSecret'],
        );
        self::assertStringNotContainsString(
            'rotated-secret',
            $controller->edit($this->settings)->render(),
        );
    }

    public function test_rejects_unknown_drivers_and_fields(): void
    {
        $captcha = $this->app->make(CaptchaManager::class);
        $captcha->extend('custom', static fn () => m::mock(CaptchaDriver::class));

        $configs = $this->app->make(ConfigManager::class);

        $configs->add(
            'captcha',
            [
                'driver' => 'custom',
                'apis' => [
                    'custom' => [
                        'apiSecret' => 'original-secret',
                    ],
                ],
            ],
        );

        $before = $configs->get('captcha')->getPureAll();

        (new CaptchaRuntimeServiceProvider($this->app))->boot();

        foreach ([
            [
                'unregistered' => [
                    'secret' => 'injected',
                ],
            ],
            [
                'custom' => [
                    'unconfigured' => 'injected',
                ],
            ],
            [
                'custom' => [
                    'apiSecret' => [
                        'injected',
                    ],
                ],
            ],
            [
                'local' => [
                    'config' => 'default',
                ],
            ],
        ] as $apis) {
            try {
                (new CaptchaSettingsController)->update($this->settingsRequest([
                    'driver' => 'custom',
                    'apis' => $apis,
                ]), $this->settings);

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
                'paths' => [
                    dirname(__DIR__, 3).'/resources/views',
                ],
                'compiled' => $this->compiled,
            ],
            'captcha' => [
                'driver' => 'google',
                'apis' => [
                    'google' => [
                        'siteKey' => null,
                        'secretKey' => null,
                    ],
                ],
            ],
        ]));

        $this->app->instance('files', new Filesystem);

        $translator = new Translator(new ArrayLoader, 'en');
        $this->app->instance(TranslationTranslator::class, $translator);
        $this->app->instance('validator', new Factory($translator, $this->app));
        $this->app->alias('validator', ValidationFactory::class);
        $this->app->instance(
            'session.store',
            new Store('captcha-test', new ArraySessionHandler(120)),
        );

        $this->app->instance('session', $this->app->make('session.store'));

        $request = Request::create('https://captcha.example.test/settings/captcha');
        $request->setLaravelSession($this->app->make('session.store'));
        $this->app->instance('request', $request);
        $this->app->register(RoutingServiceProvider::class);
        $this->app
            ->make('router')
            ->post('settings/captcha', static fn () => '')
            ->name('settings.captcha.update');

        $this->app
            ->make('router')
            ->getRoutes()
            ->refreshNameLookups();

        $this->app->register(ViewServiceProvider::class);

        $site = m::mock();
        $site->shouldReceive('getCurrentSiteKey')->andReturn('default');
        $this->app->instance(SiteHandler::class, $site);

        /** @var ConfigRepository&MockInterface $repository */
        $repository = m::mock(ConfigRepository::class);
        $repository->shouldReceive('find')
            ->andReturnUsing(
                fn ($siteKey, $name) => isset($this->stored[$siteKey][$name]) ? new ConfigEntity($this
                    ->stored[$siteKey][$name]) : null,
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
        $presenter->shouldReceive('make')
            ->with(
                'settings.captcha',
                m::type('array'),
            )
            ->andReturnUsing(fn ($view, $data) => $this->app->make('view')->make(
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

    private function settingsRequest(array $input): UpdateCaptchaSettingsRequest
    {
        $request = UpdateCaptchaSettingsRequest::createFrom(Request::create('/settings/captcha', 'POST', $input));
        $request
            ->setContainer($this->app)
            ->setRedirector($this->app->make('redirect'))
            ->validateResolved();

        return $request;
    }
}
