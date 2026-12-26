<?php

/**
 * Class ComposerTransportAdmissionTest
 *
 * @category    Console
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Operation\Concerns;

use Tests\Feature\ComposerTransportAdmissionTest;

use function config_file_generate as Globalconfig_file_generate;
use function extension_loaded as Globalextension_loaded;
use function ini_get as Globalini_get;

function extension_loaded($extension)
{
    return $extension === 'curl' && ComposerTransportAdmissionTest::$transport !== null
        ? ComposerTransportAdmissionTest::$transport['curl']
        : Globalextension_loaded($extension);
}

function ini_get($setting)
{
    return $setting === 'allow_url_fopen' && ComposerTransportAdmissionTest::$transport !== null
        ? ComposerTransportAdmissionTest::$transport['streams']
        : Globalini_get($setting);
}

function config_file_generate($key, $config)
{
    if (ComposerTransportAdmissionTest::$transport !== null) {
        ComposerTransportAdmissionTest::$generatedConfigs[$key] = $config;

        return;
    }

    Globalconfig_file_generate($key, $config);
}

namespace App\Http\Controllers;

use function App\Console\Commands\Operation\Concerns\extension_loaded as Concernsextension_loaded;
use function App\Console\Commands\Operation\Concerns\ini_get as Concernsini_get;

function extension_loaded($extension)
{
    return Concernsextension_loaded($extension);
}

function ini_get($setting)
{
    return Concernsini_get($setting);
}

namespace Tests\Feature;

use App\Console\Commands\Operation\Concerns\RunsComposer;
use App\Facades\XePresenter;
use App\Http\Controllers\PluginInstallController;
use App\Http\Controllers\UpdateController;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Facade;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Xpressengine\Foundation\Application;
use Xpressengine\Foundation\Operator;
use Xpressengine\Foundation\ReleaseProvider;
use Xpressengine\Plugin\PluginCollection;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Plugin\PluginProvider;
use Xpressengine\Presenter\Presentable;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Translation\Translator;

/**
 * Class ComposerTransportAdmissionTest
 *
 * @category    Console
 * @package     App\Console\Commands\Operation\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ComposerTransportAdmissionTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public static ?array $transport = null;

    public static array $generatedConfigs = [];

    private Application $app;

    private Container $previousApp;

    private $previousFacadeApp;

    #[DataProvider('transports')]
    public function test_composer_preflight_accepts_either_transport(
        bool $curl,
        string $streams,
        bool $available,
    ): void {
        self::$transport = [
            'curl' => $curl,
            'streams' => $streams,
        ];

        $root = sys_get_temp_dir().'/xe-transport-'.bin2hex(random_bytes(8));
        $files = new Filesystem();

        foreach (
            [
                'storage/app',
                'plugins',
                'vendor/composer',
                'config',
            ] as $directory
        ) {
            $files->makeDirectory($root.'/'.$directory, 0700, true);
        }

        foreach (
            [
                'storage/app/composer.plugins.json',
                'storage/app/operations.json',
                'composer.lock',
                'vendor/composer/installed.json',
            ] as $file
        ) {
            $files->put($root.'/'.$file, '{}');
        }

        $base = $this->app->basePath();
        $storage = $this->app->storagePath();
        $config = $this->app->configPath();

        $this->app->setBasePath($root);
        $this->app->useStoragePath($root.'/storage');
        $this->app->useConfigPath($root.'/config');

        $runner = new class () extends Command {
            use RunsComposer;

            protected $signature = 'test:composer-transport';

            public bool $checkedHome = false;

            public function handle(): int
            {
                $this->prepareComposer();

                return self::SUCCESS;
            }

            protected function checkComposerHome(): void
            {
                $this->checkedHome = true;
            }
        };

        $runner->setLaravel($this->app);
        $tester = new CommandTester($runner);

        try {
            try {
                $this->assertSame(Command::SUCCESS, $tester->execute([]));
                $this->assertTrue(
                    $available,
                    'Preflight admitted Composer without a transport.',
                );
            } catch (Exception $exception) {
                $this->assertFalse($available, $exception->getMessage());
                $this->assertStringContainsString(
                    'curl extension or allow_url_fopen',
                    $exception->getMessage(),
                );
            }

            $this->assertSame($available, $runner->checkedHome);

            $this->assertSame(
                $available ? [] : [
                    'xe' => [
                        'console_allow_url_fopen' => false,
                    ],
                ],
                self::$generatedConfigs,
            );

            if ($available) {
                $this->assertStringContainsString(
                    'Check writable composer.lock',
                    $tester->getDisplay(),
                );
            }
        } finally {
            $this->app->setBasePath($base);
            $this->app->useStoragePath($storage);
            $this->app->useConfigPath($config);

            $files->deleteDirectory($root);
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    #[DataProvider('transports')]
    public function test_both_views_report_transport_availability(
        bool $curl,
        string $streams,
        bool $available,
    ): void {
        define('__XE_VERSION__', '3.1.3');

        self::$transport = [
            'curl' => $curl,
            'streams' => $streams,
        ];

        /** @var PluginCollection&MockInterface $collection */
        $collection = Mockery::mock(PluginCollection::class);
        $collection->shouldReceive('fetchByInstallType')
            ->once()
            ->with('fetched')
            ->andReturn([]);

        /** @var PluginHandler&MockInterface $handler */
        $handler = Mockery::mock(PluginHandler::class);
        $handler->shouldReceive('getAllPlugins')
            ->twice()
            ->with(true)
            ->andReturn($collection);

        /** @var PluginProvider&MockInterface $provider */
        $provider = Mockery::mock(PluginProvider::class);
        $provider->shouldReceive('search')
            ->once()
            ->with(
                ['collection' => 'extension'],
                1,
                6,
            )
            ->andReturn(
                (object)[
                    'items' => (object)[
                        'data' => [],
                        'total' => 0,
                        'per_page' => 6,
                        'current_page' => 1,
                    ],
                    'counts' => (object)[
                        'free' => 0,
                        'charge' => 0,
                        'mySite' => 0,
                    ],
                ],
            );
        $provider->shouldNotReceive('sync');

        $presentable = Mockery::mock(Presentable::class);

        XePresenter::shouldReceive('setSettingsSkinTargetId')
            ->once()
            ->with('plugins');

        $componentTypes = [
            'theme' => 'xe::theme',
            'skin' => 'xe::skin',
            'settingsSkin' => 'xe::settingsSkin',
            'settingsTheme' => 'xe::settingsTheme',
            'widget' => 'xe::widget',
            'module' => 'xe::module',
            'editor' => 'xe::editor',
            'editortool' => 'xe::editorTool',
            'uiobject' => 'xe::uiobject',
            'FieldType' => 'xe::dynamicField',
            'FieldSkin' => 'xe::dynamicFieldSkin',
        ];

        /** @var Translator&MockInterface $translator */
        $translator = Mockery::mock(Translator::class);

        foreach ($componentTypes as $label) {
            $translator->shouldReceive('get')
                ->once()
                ->with($label, [], null)
                ->andReturn($label);
        }

        $this->app->instance(Translator::class, $translator);

        foreach (['install.index', 'update.show'] as $view) {
            XePresenter::shouldReceive('make')
                ->once()
                ->withArgs(
                    function ($actualView, $data) use ($view, $available, $componentTypes) {
                        return $actualView === $view
                            && $data['available'] === $available
                            && (
                                $view !== 'install.index' || $data['componentTypes'] === $componentTypes
                            );
                    },
                )
                ->andReturn($presentable);
        }

        $controller = new PluginInstallController();

        $this->assertSame($presentable, $controller->index($provider, $handler));

        $operator = new Operator(
            sys_get_temp_dir().'/xe-transport-'.bin2hex(random_bytes(8)).'.json',
        );

        $release = new ReleaseProvider(new Filesystem(), new Client([
            'handler' => new MockHandler([new Response(200, [], '3.0.0.zip')]),
        ]));

        $updateController = new UpdateController($this->app);
        $result = $updateController->show(
            $operator,
            $release,
            $handler,
            $provider,
        );

        $this->assertSame($presentable, $result);
    }

    public static function transports(): array
    {
        return [
            'curl with disabled streams' => [
                true,
                '0',
                true,
            ],
            'streams without curl' => [
                false,
                '1',
                true,
            ],
            'neither transport' => [
                false,
                '0',
                false,
            ],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousApp = Container::getInstance();
        $this->previousFacadeApp = Facade::getFacadeApplication();

        $this->app = new Application(dirname(__DIR__, 2));
        $this->app->instance('config', new Repository([
            'app' => [
                'env' => 'testing',
            ],
        ]));

        Facade::setFacadeApplication($this->app);
        XePresenter::swap(Mockery::mock(Presenter::class));

        if (! class_exists('XePresenter')) {
            class_alias(XePresenter::class, 'XePresenter');
        }

        $routes = new RouteCollection();

        $routes->add(
            (new Route(
                'GET',
                '/plugins/install',
                [],
            ))->name('settings.plugins.install.items'),
        );

        $this->app->instance(
            'url',
            new UrlGenerator($routes, Request::create('http://localhost')),
        );
    }

    protected function tearDown(): void
    {
        self::$transport = null;
        self::$generatedConfigs = [];
        XePresenter::clearResolvedInstance(Presenter::class);
        Facade::setFacadeApplication($this->previousFacadeApp);
        Container::setInstance($this->previousApp);

        parent::tearDown();
    }
}
