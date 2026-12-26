<?php

/**
 * Class WidgetCommonBehaviorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Widget;

use App\Facades\XeLang;
use App\UIObjects\Form\Form;
use App\UIObjects\Form\FormFile;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Facade;
use InvalidArgumentException;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;
use stdClass;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;
use Xpressengine\Theme\Constructs\GenericTheme;
use Xpressengine\Translation\Translator;
use Xpressengine\UIObject\Stores\UIObjectAliasStore;
use Xpressengine\UIObject\Stores\UIObjectComponentStore;
use Xpressengine\UIObject\UIObjectFactory;
use Xpressengine\UIObject\UIObjectHandler;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Components\UIObjects\Form\FormWidgetBoxCheckbox;
use Xpressengine\Widget\Components\UIObjects\Form\FormWidgetBoxRadio;
use Xpressengine\Widget\Components\UIObjects\Form\FormWidgetBoxSelect;
use Xpressengine\Widget\Components\UIObjects\WidgetRenderUIObject as WidgetRender;
use Xpressengine\Widget\Constructs\AbstractWidget;
use Xpressengine\Widget\Exceptions\NotFoundWidgetException;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Models\WidgetBoxHistory;
use Xpressengine\Widget\Presenters\Contracts\PresenterInterface;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\Stores\WidgetErrorDisplayRatingStore;
use Xpressengine\Widget\WidgetBoxHandler;
use Xpressengine\Widget\WidgetFactory;
use Xpressengine\Widget\WidgetHandler;

/**
 * Class WidgetCommonBehaviorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetCommonBehaviorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private $previous;

    private $previousFacade;

    private $previousResolved;

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_locale_lists_reach_the_real_widget_filter(): void
    {
        $widget = new class extends AbstractWidget
        {
            protected function init()
            {
            }

            public function render()
            {
                return 'visible';
            }
        };

        /** @var PluginRegister&MockInterface $register */
        $register = Mockery::mock(PluginRegister::class);
        $register->shouldReceive('get')->andReturn($widget::class);

        /** @var Guard&MockInterface $guard */
        $guard = Mockery::mock(Guard::class);
        /** @var UserInterface&MockInterface $user */
        $user = Mockery::mock(UserInterface::class);
        $user->shouldReceive('getRating')->andReturn(Rating::GUEST);
        $guard->shouldReceive('user')->andReturn($user);

        app()->instance(PluginRegister::class, $register);
        app()->instance(Guard::class, $guard);
        app()->instance(ExceptionHandler::class, Mockery::mock(ExceptionHandler::class));
        app()->instance(Factory::class, Mockery::mock(Factory::class));

        /** @var AuthFactory&MockInterface $auth */
        $auth = Mockery::mock(AuthFactory::class);
        $auth->shouldReceive('guard')->andReturn($guard);
        app()->instance(AuthFactory::class, $auth);
        app()->instance(SkinHandler::class, new class
        {
            public function has($id)
            {
                return true;
            }
        });

        $lang = Mockery::mock();
        $lang->shouldReceive('getLocale')->andReturn('ko');

        $previousFacade = Facade::getFacadeApplication();

        Facade::setFacadeApplication(app());

        if (! class_exists('XeLang', false)) {
            class_alias(XeLang::class, 'XeLang');
        }

        XeLang::swap($lang);

        try {
            $args = [
                'id' => 'widget/test@locale',
                'title' => 'Locale',
                'skin-id' => 'skin/test@locale',
                'locale' => [
                    ' en ',
                    '',
                    'ko',
                    'ko',
                    0,
                    new stdClass,
                ],
            ];

            $this->assertSame(
                'visible',
                app()->makeWith(WidgetRender::class, ['args' => $args])->render(),
            );

            $html = widget('widget/test@locale', $args, function (): never {
                $this->fail('The legacy callback must not run during rendering.');
            });
            $this->assertSame('visible', $html->toHtml());

            $args['locale'] = ['en', 'ja'];

            $this->assertSame(
                '',
                app()->makeWith(WidgetRender::class, ['args' => $args])->render(),
            );
        } finally {
            Facade::clearResolvedInstance(Translator::class);
            Facade::setFacadeApplication($previousFacade);
        }
    }

    public static function invalidWidgetRenderArguments(): iterable
    {
        $valid = [
            'id' => 'widget/test@render',
            'title' => 'Title',
            'skin-id' => 'skin/test@render',
        ];

        foreach ([
            'id',
            'title',
            'skin-id',
        ] as $key) {
            yield $key => [array_replace(
                $valid,
                [
                    $key => [],
                ],
            )];
        }
    }

    #[DataProvider('invalidWidgetRenderArguments')]
    public function test_renderer_rejects_invalid_public_metadata(array $arguments): void
    {
        app()->instance(PluginRegister::class, Mockery::mock(PluginRegister::class));
        app()->instance(AuthFactory::class, Mockery::mock(AuthFactory::class));

        $widget = app()->makeWith(WidgetRender::class, ['args' => $arguments]);

        $this->expectException(InvalidArgumentException::class);

        $widget->render();
    }

    public function test_honors_configured_and_runtime_error_ratings(): void
    {
        app()->instance('config', new Repository([
            'xe' => [
                'widget' => [
                    'error' => [
                        'display_ratings' => [
                            ' configured ',
                            false,
                        ],
                    ],
                ],
            ],
        ]));

        app()->instance(RegisterContainer::class, new RegisterContainer);

        /** @var PluginRegister&MockInterface $registry */
        $registry = Mockery::mock(PluginRegister::class);
        $registry->shouldReceive('get')->andReturn(null);

        /** @var Guard&MockInterface $guard */
        $guard = Mockery::mock(Guard::class);
        /** @var UserInterface&MockInterface $user */
        $user = Mockery::mock(UserInterface::class);
        $user->shouldReceive('getRating')
            ->andReturn('configured', 'runtime');
        $guard->shouldReceive('user')->andReturn($user);

        /** @var Factory&MockInterface $view */
        $view = Mockery::mock(Factory::class);
        /** @var View&MockInterface $errorView */
        $errorView = Mockery::mock(View::class);
        $errorView->shouldReceive('render')
            ->twice()
            ->andReturn('permitted error');

        $view->shouldReceive('make')
            ->twice()
            ->with('widget.error', Mockery::type('array'))
            ->andReturn($errorView);

        /** @var ExceptionHandler&MockInterface $reporter */
        $reporter = Mockery::mock(ExceptionHandler::class);
        $reporter->shouldReceive('report')
            ->twice()
            ->with(Mockery::type(NotFoundWidgetException::class));
        app()->instance(ExceptionHandler::class, $reporter);
        app()->instance(Translator::class, new class
        {
            public function get($key, $parameters = [], $locale = null)
            {
                return $key;
            }
        });

        app()->instance(PluginRegister::class, $registry);
        app()->instance(Guard::class, $guard);
        app()->instance(Factory::class, $view);

        $ratings = new WidgetErrorDisplayRatingStore(
            app(RegisterContainer::class),
            config('xe.widget.error.display_ratings'),
        );

        app()->instance(WidgetErrorDisplayRatingStore::class, $ratings);

        $handler = app(WidgetHandler::class);

        $this->assertSame('permitted error', $handler->render('missing'));

        $ratings->replaceDisplayRatings([
            '',
            null,
        ]);

        $ratings->addDisplayRating(' runtime ');

        $this->assertSame('permitted error', $handler->render('missing'));
    }

    public function test_injects_config_and_dependencies(): void
    {
        $dependency = new stdClass;
        app()->instance(stdClass::class, $dependency);

        /** @var PluginRegister&MockInterface $register */
        $register = Mockery::mock(PluginRegister::class);
        $register->shouldReceive('get')
            ->with('widget/test@injected')
            ->andReturn(InjectedWidgetFixture::class);
        app()->instance(PluginRegister::class, $register);

        /** @var InjectedWidgetFixture $widget */
        $widget = app(WidgetFactory::class)->make(
            'widget/test@injected',
            ['value' => 'configuration'],
        );

        $this->assertSame($dependency, $widget->dependency);
        $this->assertSame('configuration', $widget->render());
    }

    public function test_string_settings_views_get_args_and_class(): void
    {
        /** @var ExceptionHandler&MockInterface $handler */
        $handler = Mockery::mock(ExceptionHandler::class);
        $handler->shouldNotReceive('report');
        app()->instance(ExceptionHandler::class, $handler);

        /** @var Factory&MockInterface $view */
        $view = Mockery::mock(Factory::class);
        app()->instance(Factory::class, $view);

        $widget = new class(['value' => 'kept']) extends AbstractWidget
        {
            public static function info($key = null, $default = null)
            {
                return $key === 'setting' ? 'settings' : $default;
            }

            protected function view(string $view): string
            {
                return 'fixture.settings';
            }

            public function render()
            {
                return '';
            }
        };

        /** @var View&MockInterface $settingsView */
        $settingsView = Mockery::mock(View::class);

        $view->shouldReceive('make')
            ->once()
            ->with(
                'fixture.settings',
                [
                    'config' => [
                        'value' => 'kept',
                    ],
                    '_skin' => $widget::class,
                ],
                [],
            )
            ->andReturn($settingsView);

        $this->assertSame(['value' => 'kept'], $widget->setting());
        $this->assertSame($settingsView, $widget->renderSetting($widget->setting()));
    }

    public function test_missing_schema_silently_keeps_settings(): void
    {
        /** @var ExceptionHandler&MockInterface $handler */
        $handler = Mockery::mock(ExceptionHandler::class);
        $handler->shouldNotReceive('report');
        app()->instance(ExceptionHandler::class, $handler);

        $widget = new class(['title' => 'Dashboard']) extends AbstractWidget
        {
            protected static $info = ['name' => 'Dashboard'];

            public function render()
            {
                return $this->setting()['title'];
            }
        };

        $this->assertSame('Dashboard', $widget->render());
        $this->assertSame('', $widget->renderSetting());
    }

    public function test_reports_schema_errors_and_keeps_settings(): void
    {
        /** @var ExceptionHandler&MockInterface $handler */
        $handler = Mockery::mock(ExceptionHandler::class);
        $handler->shouldReceive('report')
            ->once()
            ->with(Mockery::on(
                static fn ($error) => $error instanceof RuntimeException && $error->getMessage() === 'Invalid field',
            ));
        app()->instance(ExceptionHandler::class, $handler);

        $widget = new class(['title' => 'Dashboard']) extends AbstractWidget
        {
            protected static function settingFormSchema(): ?array
            {
                return [
                    'title' => [
                        '_type' => 'text',
                    ],
                ];
            }

            protected function makeSettingsForm(array $data): Form
            {
                throw new RuntimeException('Invalid field');
            }

            public function render()
            {
                return $this->setting()['title'];
            }
        };

        $this->assertSame('Dashboard', $widget->render());
    }

    public function test_widgets_and_themes_get_normalized_files(): void
    {
        /** @var File&MockInterface $file */
        $file = Mockery::mock(File::class);
        $file->makePartial();
        $file->clientname = 'download.txt';
        $file->shouldReceive('getKey')->andReturn('file-id');
        $file->shouldReceive('url')->andReturn('/files/download.txt');

        $storage = Mockery::mock();
        $storage->shouldReceive('find')
            ->with('file-id')
            ->andReturn($file);
        app()->instance(Storage::class, $storage);

        /** @var PluginRegister&MockInterface $uiRegister */
        $uiRegister = Mockery::mock(PluginRegister::class);
        $uiRegister->shouldReceive('get')
            ->with(Form::getId())
            ->andReturn(Form::class);
        $uiRegister->shouldReceive('get')
            ->with(FormFile::getId())
            ->andReturn(FormFile::class);

        $aliases = new UIObjectAliasStore([
            'form' => Form::getId(),
            'formFile' => FormFile::getId(),
        ]);

        $components = new UIObjectComponentStore($uiRegister);

        app()->instance(UIObjectHandler::class, new UIObjectHandler(
            $aliases,
            $components,
            new UIObjectFactory($aliases, $components, app()),
        ));

        $widget = new class(['download' => 'file-id']) extends AbstractWidget
        {
            protected static $info = [
                'setting' => [
                    'download' => [
                        '_type' => 'file',
                    ],
                ],
            ];

            public function render()
            {
                return $this->setting()['download'];
            }
        };

        $theme = new class extends GenericTheme
        {
            protected static $info = [
                'setting' => [
                    'download' => [
                        '_type' => 'file',
                    ],
                ],
            ];

            public function render()
            {
                return $this->setting()->get('download');
            }
        };

        $theme->setSetting(new ConfigEntity([
            'name' => 'theme.settings.fixture.0',
            'vars' => '{"download":"file-id"}',
        ]));

        $expected = [
            'id' => 'file-id',
            'filename' => 'download.txt',
            'url' => '/files/download.txt',
        ];

        $this->assertSame($expected, $widget->render());
        $this->assertSame($expected, $theme->render());

        /** @var ExceptionHandler&MockInterface $reporter */
        $reporter = Mockery::mock(ExceptionHandler::class);
        $reporter->shouldReceive('report')
            ->twice()
            ->with(Mockery::type(RuntimeException::class));
        app()->instance(ExceptionHandler::class, $reporter);

        $storage->shouldReceive('find')
            ->with('missing-file')
            ->andThrow(new RuntimeException('storage unavailable'));

        $widgetClass = $widget::class;
        $failedWidget = new $widgetClass(['download' => 'missing-file']);

        $theme->setSetting(new ConfigEntity([
            'name' => 'theme.settings.fixture.1',
            'vars' => '{"download":"missing-file"}',
        ]));

        $this->assertSame('missing-file', $failedWidget->render());
        $this->assertSame('missing-file', $theme->render());
    }

    public function test_box_controls_exclude_other_sites_boxes(): void
    {
        app()->instance(SiteHandler::class, new class
        {
            public function getCurrentSiteKey()
            {
                return 'current';
            }
        });

        app()->instance(Translator::class, new class
        {
            public function get($key, $parameters = [], $locale = null)
            {
                return $key;
            }
        });

        app()->alias(SiteHandler::class, 'xe.site');
        app()->instance(
            \Xpressengine\Permission\Repositories\Concerns\PermissionRepository::class,
            Mockery::mock(
                \Xpressengine\Permission\Repositories\Concerns\PermissionRepository::class,
            ),
        );

        $handler = app()->make(WidgetBoxHandler::class);

        $boxes = new Collection([
            new WidgetBox([
                'id' => 'visible',
                'site_key' => 'current',
                'title' => 'Visible',
            ]),
            new WidgetBox([
                'id' => 'hidden',
                'site_key' => 'other',
                'title' => 'Other private title',
            ]),
        ]);

        foreach ([
            FormWidgetBoxCheckbox::class,
            FormWidgetBoxRadio::class,
            FormWidgetBoxSelect::class,
        ] as $class) {
            $html = (string) (new $class(
                $handler,
                [
                    'name' => 'box',
                    'widgetBoxes' => $boxes,
                ],
            ))->render();

            $this->assertStringContainsString('Visible', $html);
            $this->assertStringNotContainsString('Other private title', $html);
        }

        $empty = (string) (new FormWidgetBoxSelect(
            $handler,
            [
                'name' => 'box',
                'widgetBoxes' => new Collection,
            ],
        ))->render();

        $this->assertStringContainsString(' disabled', $empty);
    }

    public function test_history_keeps_missing_widget_and_skin_data(): void
    {
        app()->instance(WidgetHandler::class, new class
        {
            public function getAll()
            {
                return [];
            }
        });

        app()->instance(SkinHandler::class, new class
        {
            public function has($id): bool
            {
                return false;
            }
        });

        $payload = [
            '@attributes' => [
                'id' => 'missing',
                'skin-id' => 'missing-skin',
            ],
            'value' => [
                'preserved',
            ],
        ];

        $history = new WidgetBoxHistory([
            'content' => [
                [
                    'cols' => [
                        [
                            'grid' => [
                                'md' => 12,
                            ],
                            'widgets' => [
                                $payload,
                            ],
                        ],
                    ],
                ],
            ],
            'options' => [
                'presenter' => XEUIPresenter::class,
            ],
        ]);

        $this->assertSame($payload, $history->getContent()[0]['cols'][0]['widgets'][0]);

        $data = $history->getEditorData()[0]['cols'][0]['widgets'][0];

        $this->assertSame(['preserved'], $data['value']);
        $this->assertSame('', $data['widgetName']);
        $this->assertSame('', $data['skinName']);
        $this->assertSame('activate', $data['@attributes']['activate']);

        $custom = new class implements PresenterInterface
        {
            public function render(): string
            {
                return 'custom';
            }
        };

        $history->options = ['presenter' => $custom::class];

        $this->assertSame($custom::class, $history->getPresenter());
        $this->assertFalse($history->isSupportContainer());
        $this->assertSame(
            ['preserved'],
            $history->getEditorData()[0]['cols'][0]['widgets'][0]['value'],
        );

        $history->options = null;

        $this->assertSame(XEUIPresenter::class, $history->getPresenter());
    }

    protected function setUp(): void
    {
        $this->previous = Container::getInstance();
        $this->previousFacade = Facade::getFacadeApplication();
        $this->previousResolved = (new ReflectionProperty(
            Facade::class,
            'resolvedInstance',
        ))->getValue();

        Container::setInstance(new Container);

        app()->instance(ContainerContract::class, app());

        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(app());
    }

    protected function tearDown(): void
    {
        Facade::setFacadeApplication($this->previousFacade);

        (new ReflectionProperty(
            Facade::class,
            'resolvedInstance',
        ))->setValue(
            null,
            $this->previousResolved,
        );

        Container::setInstance($this->previous);
    }
}

/**
 * Class InjectedWidgetFixture
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class InjectedWidgetFixture extends AbstractWidget
{
    public function __construct(
        $config,
        public stdClass $dependency,
    ) {
        parent::__construct($config);
    }

    public function render()
    {
        return $this->setting()['value'];
    }

    protected function init()
    {
    }
}
