<?php

/**
 * Class ThemeCommonBehaviorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Theme;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Facade;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use stdClass;
use Tests\Fixtures\ThemeRenderer;
use TypeError;
use Xpressengine\AppConfig\Stores\DebugConfigStore;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Media\MediaManager;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage;
use Xpressengine\Theme\Actions\ThemeErrorResponseAction;
use Xpressengine\Theme\Actions\ThemeSettingFileAction;
use Xpressengine\Theme\Constructs\AbstractTheme;
use Xpressengine\Theme\Stores\ThemeConfigStore;
use Xpressengine\Theme\Stores\ThemeErrorDisplayRatingStore;
use Xpressengine\Theme\ThemeEntity;
use Xpressengine\Theme\ThemeEntityFactory;
use Xpressengine\Theme\ThemeFactory;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class ThemeCommonBehaviorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeCommonBehaviorTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_injects_dependencies_before_init(): void
    {
        $previous = Container::getInstance();

        Container::setInstance(new Container);

        try {
            $dependency = new stdClass;
            app()->instance(stdClass::class, $dependency);

            $factory = new ThemeEntityFactory(new ThemeFactory(app()));
            $theme = $factory->make(InjectedThemeFixture::class);
            /** @var InjectedThemeFixture $component */
            $component = $theme->getTheme();

            $this->assertSame($dependency, $component->dependency);
            $this->assertSame('initialized', $theme->render());
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_init_receives_instance_config(): void
    {
        $previous = Container::getInstance();

        Container::setInstance(new Container);

        try {
            $config = new ConfigEntity([
                'name' => 'theme.fixture',
                'vars' => '{"label":"first"}',
            ]);

            $factory = new ThemeEntityFactory(new ThemeFactory(app()));
            $theme = $factory->make(ConfiguredThemeFixture::class, $config);

            $this->assertSame('first', $theme->render());

            $config->set('label', 'second');
            $theme = $factory->make(ConfiguredThemeFixture::class, $config);

            $this->assertSame('second', $theme->render());

            $legacy = $factory->make(LegacyConfiguredThemeFixture::class, $config);

            $this->assertSame('second', $legacy->render());
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_reports_errors_with_debug_rating_privacy(): void
    {
        $previous = Container::getInstance();
        $previousFacade = Facade::getFacadeApplication();
        $container = new Container;
        Container::setInstance($container);
        Facade::setFacadeApplication($container);

        $container->instance('config', new Repository([
            'app' => [
                'debug' => true,
            ],
            'xe' => [
                'theme' => [
                    'error' => [
                        'display_ratings' => [
                            ' configured ',
                            false,
                        ],
                    ],
                ],
            ],
        ]));

        Facade::clearResolvedInstance(DebugConfigStore::class);

        $container->instance(
            DebugConfigStore::class,
            new DebugConfigStore($container->make('config')),
        );

        $container->instance(RegisterContainer::class, new RegisterContainer);

        /** @var UserInterface&MockInterface $user */
        $user = Mockery::mock(UserInterface::class);
        $user->shouldReceive('getRating')->andReturn(
            Rating::SUPER,
            Rating::GUEST,
            'configured',
            'runtime',
        );

        /** @var Guard&MockInterface $guard */
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('user')->andReturn($user);

        /** @var ExceptionHandler&MockInterface $reporter */
        $reporter = Mockery::mock(ExceptionHandler::class);
        $reporter->shouldReceive('report')
            ->times(7)
            ->with(Mockery::type(TypeError::class));
        $container->instance(ExceptionHandler::class, $reporter);

        /** @var ViewFactory&MockInterface $view */
        $view = Mockery::mock(ViewFactory::class);
        /** @var View&MockInterface $rendered */
        $rendered = Mockery::mock(View::class);
        $rendered->shouldReceive('render')
            ->times(3)
            ->andReturn('authorized error view');

        $view->shouldReceive('make')
            ->times(3)
            ->with(
                'theme.error',
                ['message' => 'private theme failure'],
            )
            ->andReturn($rendered);
        $container->instance(ViewFactory::class, $view);

        try {
            /** @var ThemeHandler&MockInterface $handler */
            $handler = Mockery::mock(ThemeHandler::class);
            $broken = new ThemeEntity(new BrokenThemeFixture);
            $deferred = Mockery::mock(View::class);
            $deferred->shouldReceive('with')->once()->with('content', 'body')->andReturnSelf();
            $deferred->shouldReceive('render')->once()->andThrow(new TypeError('private theme failure'));
            $theme = Mockery::mock(BrokenThemeFixture::class)->makePartial();
            $theme->shouldReceive('render')->once()->andReturn($deferred);
            $handler->shouldReceive('resolveAssignedTheme')
                ->andReturn($broken, new ThemeEntity($theme), $broken);

            $ratings = new ThemeErrorDisplayRatingStore(
                $container->make(RegisterContainer::class),
                $container->make('config')->get('xe.theme.error.display_ratings'),
            );

            $renderer = ThemeRenderer::make(
                $handler,
                $guard,
                new ThemeErrorResponseAction(
                    $reporter,
                    $view,
                    $ratings,
                ),
            );

            $this->assertSame('authorized error view', $renderer->renderAssignedTheme(''));
            $this->assertSame('', $renderer->renderAssignedTheme('body'));
            $this->assertSame('authorized error view', $renderer->renderAssignedTheme(''));

            $this->assertSame('', $renderer->renderAssignedTheme(''));

            $ratings->replaceDisplayRatings(['', false]);
            $ratings->addDisplayRating(' runtime ');

            $this->assertSame('authorized error view', $renderer->renderAssignedTheme(''));

            $container->make('config')->set('app.debug', false);

            $this->assertSame('', $renderer->renderAssignedTheme(''));

            $container->make('config')->set('app.debug', 'false');

            $this->assertSame('', $renderer->renderAssignedTheme(''));
        } finally {
            Facade::clearResolvedInstance(DebugConfigStore::class);
            Container::setInstance($previous);
            Facade::setFacadeApplication($previousFacade);
        }
    }

    public function test_file_deletion_preserves_other_bindings(): void
    {
        $previous = Container::getInstance();

        Container::setInstance(new Container);

        /** @var Storage&MockInterface $storage */
        $storage = Mockery::mock(Storage::class);
        /** @var FileRepository&MockInterface $repository */
        $repository = Mockery::mock(FileRepository::class);
        $file = new File;

        $repository->shouldReceive('fetchIn')
            ->once()
            ->with(['file-id'])
            ->andReturn($file->newCollection([$file]));

        $storage->shouldReceive('unBind')
            ->once()
            ->with('theme/test@files.0', $file, true);
        $storage->shouldReceive('unBindAll')
            ->once()
            ->with('theme/test@files.0', true);

        try {
            $files = new ThemeSettingFileAction(
                new ThemeConfigStore(new Repository),
                $repository,
                $storage,
                Mockery::mock(MediaManager::class),
            );

            $config = new ConfigEntity([
                'name' => 'theme.test',
                'vars' => json_encode([
                    '_configId' => 'theme/test@files.0',
                    'image' => [
                        'id' => 'file-id',
                    ],
                ]),
            ]);

            $this->assertSame(
                ['image' => null],
                $files->resolveFileReferences($config, ['image' => '__delete_file__']),
            );

            $files->deleteThemeConfigFileBindings($config->get('_configId'));
        } finally {
            Container::setInstance($previous);
        }
    }
}

/**
 * Class InjectedThemeFixture
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class InjectedThemeFixture extends AbstractTheme
{
    private $initialized;

    public function __construct(
        public stdClass $dependency,
    ) {
        parent::__construct();
    }

    public function render()
    {
        return $this->initialized;
    }

    protected function init(): void
    {
        $this->initialized = 'initialized';
    }
}

/**
 * Class ConfiguredThemeFixture
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ConfiguredThemeFixture extends AbstractTheme
{
    private $label;

    public function render()
    {
        return $this->label;
    }

    protected function init(): void
    {
        $this->label = $this->config === null ? '' : $this->config->get('label');
    }
}

/**
 * Class LegacyConfiguredThemeFixture
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class LegacyConfiguredThemeFixture extends ConfiguredThemeFixture
{
    public function __construct()
    {
    }
}

/**
 * Class BrokenThemeFixture
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class BrokenThemeFixture extends AbstractTheme
{
    public function render()
    {
        throw new TypeError('private theme failure');
    }

    public function renderSetting(?ConfigEntity $config = null)
    {
        throw new TypeError('private theme failure');
    }
}
