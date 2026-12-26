<?php

/**
 * Class RenderingTestCase
 *
 * @category    Tests
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Support;

use App\UIObjects\Form\Form;
use App\UIObjects\Form\FormColorpicker;
use App\UIObjects\Form\FormEditor;
use App\UIObjects\Form\FormFeedback;
use App\UIObjects\Form\FormFile;
use App\UIObjects\Form\FormImage;
use App\UIObjects\Form\FormMediaLibraryImage;
use App\UIObjects\Form\FormScriptEditor;
use App\UIObjects\Form\FormText;
use Closure;
use DOMDocument;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Routing\UrlGenerator as UrlGeneratorContract;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\View;
use Illuminate\View\ViewServiceProvider;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Xpressengine\AppConfig\Providers\AppConfigBindServiceProvider;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Presenter\Html\Tags\BodyClass;
use Xpressengine\Presenter\Html\Tags\CSSFile;
use Xpressengine\Presenter\Html\Tags\Html;
use Xpressengine\Presenter\Html\Tags\IconFile;
use Xpressengine\Presenter\Html\Tags\JSFile;
use Xpressengine\Presenter\Html\Tags\JSVariable;
use Xpressengine\Presenter\Html\Tags\Meta;
use Xpressengine\Presenter\Html\Tags\Preload;
use Xpressengine\Presenter\Html\Tags\Route as TagsRoute;
use Xpressengine\Presenter\Html\Tags\Rule;
use Xpressengine\Presenter\Html\Tags\Title;
use Xpressengine\Presenter\Html\Tags\Translation;
use Xpressengine\Presenter\Providers\PresenterServiceProvider;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Storage\Support\UrlMaker;
use Xpressengine\Translation\Translator;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Providers\UIObjectBindServiceProvider;
use Xpressengine\User\Models\Guest;

/**
 * Class RenderingTestCase
 *
 * @category    Tests
 * @package     Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class RenderingTestCase extends TestCase
{
    use MockeryPHPUnitIntegration;

    private $previousContainer;

    private $previousFacade;

    private $previousResolved;

    private $previousUrls;

    protected Application $app;

    protected RouteCollection $routes;

    protected string $directory;

    protected File $file;

    private array $previousTagState = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $this->previousFacade = Facade::getFacadeApplication();

        $this->previousResolved = (new ReflectionProperty(
            Facade::class,
            'resolvedInstance',
        ))->getValue();

        $urls = new ReflectionProperty(File::class, 'urls');

        $this->previousUrls = $urls->isInitialized() ? $urls->getValue() : null;

        foreach (
            [
                Title::class => [
                    'title',
                ],
                CSSFile::class => [
                    'fileList',
                    'unloaded',
                    'sorted',
                ],
                JSFile::class => [
                    'fileList',
                    'unloaded',
                    'sorted',
                ],
                Meta::class => [
                    'tags',
                    'unloaded',
                    'aliasSeq',
                ],
                Html::class => [
                    'htmlList',
                    'unloaded',
                    'aliasSeq',
                    'sorted',
                ],
                BodyClass::class => [
                    'classes',
                ],
                Rule::class => [
                    'ruleList',
                    'loaded',
                ],
                IconFile::class => [
                    'fileList',
                ],
                JSVariable::class => [
                    'variables',
                ],
                TagsRoute::class => [
                    'routes',
                ],
                Translation::class => [
                    'keys',
                ],
                Preload::class => [
                    'tags',
                ],
                AbstractUIObject::class => [
                    'sequence',
                ],
            ] as $class => $properties
        ) {
            foreach ($properties as $property) {
                $reflection = new ReflectionProperty($class, $property);

                $this->previousTagState[] = [
                    $reflection,
                    $reflection->getValue(),
                ];
            }
        }

        $this->directory = sys_get_temp_dir().'/xe-rendering-'.bin2hex(random_bytes(8));
        (new Filesystem)->makeDirectory($this->directory, 0755, true);

        $root = dirname(__DIR__, 2);

        $this->app = new class($root) extends Application
        {
            public function runningInConsole()
            {
                return false;
            }
        };

        $this->app->instance('config', new Repository([
            'app' => [
                'debug' => false,
                'name' => 'Default Site',
                'locale' => 'en',
            ],
            'view' => [
                'paths' => [
                    $root.'/resources/views',
                ],
                'compiled' => $this->directory,
            ],
            'xe' => [
                'routing' => [
                    'fixedPrefix' => '',
                    'settingsPrefix' => 'settings',
                ],
                'HtmlWrapper' => [
                    'alert' => 'common.alert',
                ],
            ],
        ]));

        $this->app->instance('xe.register', new RegisterContainer);
        $this->app->register(AppConfigBindServiceProvider::class);
        $this->app->instance('files', new Filesystem);
        $this->app->register(ViewServiceProvider::class);

        $request = Request::create('http://render.test/');
        $this->app->instance('request', $request);

        $this->routes = new RouteCollection;
        $this->app->instance('url', new UrlGenerator($this->routes, $request));

        $session = new Store('rendering-test', new ArraySessionHandler(120));
        $session->put('_token', 'test-token');

        $this->app->instance('session', $session);
        $this->app->instance(
            Translator::class,
            new class
            {
                public function getLocale()
                {
                    return 'en';
                }

                public function getLocales()
                {
                    return ['en'];
                }

                public function getLocaleText()
                {
                    return 'English';
                }

                public function trans($key)
                {
                    return $key;
                }

                public function get($key)
                {
                    return $key;
                }
            },
        );

        $this->app->instance(
            ConfigManager::class,
            new class
            {
                public function getVal()
                {
                    return '';
                }
            },
        );

        /** @var Guard&MockInterface $guard */
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('check')->andReturn(false);
        $guard->shouldReceive('user')->andReturn(new Guest);

        /** @var AuthFactory&MockInterface $auth */
        $auth = Mockery::mock(AuthFactory::class);
        $auth->shouldReceive('guard')->andReturn($guard);
        $auth->shouldReceive('user')->andReturnUsing($guard->user(...));
        $auth->shouldReceive('check')->andReturnUsing($guard->check(...));

        $this->app->instance('auth', $auth);

        Container::setInstance($this->app);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);

        foreach (
            [
                'XeUI',
                'XeFrontend',
                'XeStorage',
                'XeLang',
                'XePresenter',
                'View',
            ] as $alias
        ) {
            $class = $alias === 'View' ? View::class : 'App\\Facades\\'.$alias;

            if (! class_exists($alias)) {
                class_alias($class, $alias);
            }
        }

        $interception = Mockery::mock();
        $interception->shouldReceive('proxy')
            ->andReturnUsing(static fn ($class) => $class);
        $this->app->instance(InterceptionHandler::class, $interception);
        $this->app->alias(InterceptionHandler::class, 'xe.interception');
        $this->app->register(PresenterServiceProvider::class);

        /** @var PluginRegister&MockInterface $register */
        $register = Mockery::mock(PluginRegister::class);

        foreach (
            [
                'form' => Form::class,
                'formText' => FormText::class,
                'formFile' => FormFile::class,
                'formImage' => FormImage::class,
                'formMedialibraryImage' => FormMediaLibraryImage::class,
                'formColorpicker' => FormColorpicker::class,
                'formEditor' => FormEditor::class,
                'formFeedback' => FormFeedback::class,
                'formScriptEditor' => FormScriptEditor::class,
            ] as $alias => $class
        ) {
            $register->shouldReceive('get')
                ->with('uiobject/'.$alias)
                ->andReturn($class);
            $register->shouldReceive('get')
                ->with($class::getId())
                ->andReturn($class);
        }

        $this->app->instance(PluginRegister::class, $register);
        $this->app->register(UIObjectBindServiceProvider::class);

        $this->file = new File;

        $this->file->setRawAttributes(
            [
                'id' => 'file-one',
                'clientname' => 'A&B "one".png',
                'mime' => 'image/png',
            ],
            true,
        );

        $this->app->instance(
            Storage::class,
            new readonly class($this->file)
            {
                public function __construct(
                    private File $file,
                ) {
                }

                public function find($id)
                {
                    return $id === $this->file->getKey() ? $this->file : null;
                }
            },
        );

        $this->app->instance(
            MediaManager::class,
            new class
            {
                public function is(File $file)
                {
                    return $file->mime === 'image/png';
                }

                public function getFileType(File $file): ?string
                {
                    return $this->is($file) ? 'image' : null;
                }

                public function make(File $file)
                {
                    $image = new class extends Image
                    {
                        public function url(?Closure $callback = null): string
                        {
                            return '/media/'.$this->getKey();
                        }
                    };

                    $image->setRawAttributes($file->getAttributes(), true);

                    return $image;
                }
            },
        );

        /** @var UrlGeneratorContract&MockInterface $urls */
        $urls = Mockery::mock(UrlGeneratorContract::class);

        $urls->shouldReceive('route')
            ->andReturn('http://render.test/files/file-one?a=1&b=2');

        File::setUrlMaker(new UrlMaker($urls, new FilesystemConfigStore(new Repository([]))));
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory($this->directory);

        if ($this->previousUrls !== null) {
            File::setUrlMaker($this->previousUrls);
        }

        foreach ($this->previousTagState as [$property, $value]) {
            $property->setValue(null, $value);
        }

        Facade::setFacadeApplication($this->previousFacade);

        (new ReflectionProperty(
            Facade::class,
            'resolvedInstance',
        ))->setValue(
            null,
            $this->previousResolved,
        );

        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    protected function document(string $html): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument;
            $document->loadHTML($html);

            return $document;
        } finally {
            libxml_clear_errors();

            libxml_use_internal_errors($previous);
        }
    }
}
