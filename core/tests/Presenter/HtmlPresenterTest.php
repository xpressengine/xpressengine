<?php

/**
 * Class HtmlPresenterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Presenter;

use Illuminate\Container\Container;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\View\Factory as ViewFactory;
use Illuminate\View\View;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\ThemeRenderer;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Presenter\Events\HtmlRenderingAfter;
use Xpressengine\Presenter\Events\HtmlRenderingBefore;
use Xpressengine\Presenter\Html\HtmlPresenter;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Seo\SeoHandler;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Theme\Constructs\AbstractTheme;
use Xpressengine\Theme\ThemeEntity;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Constructs\AbstractWidget;
use Xpressengine\Widget\WidgetParser;

/**
 * Class HtmlPresenterTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Document
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HtmlPresenterTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @var Presenter&MockInterface
     */
    protected $presenter;

    /**
     * @var SeoHandler&MockInterface
     */
    protected $seo;

    private WidgetParser $widgetParser;

    private ?ContainerContract $previousContainer = null;

    private Dispatcher $events;

    /**
     * tear down
     */
    public function tearDown(): void
    {
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    /**
     * set up
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $container = new Container;
        $this->events = new Dispatcher($container);
        $container->instance('events', $this->events);
        Container::setInstance($container);

        /** @var Presenter&MockInterface $presenter */
        $presenter = m::mock('Xpressengine\Presenter\Presenter');
        /** @var SeoHandler&MockInterface $seo */
        $seo = m::mock('Xpressengine\Seo\SeoHandler');
        $widget = new class extends AbstractWidget
        {
            public static array $ratingWhiteList = [Rating::MANAGER];

            protected function init()
            {
            }

            public function render(): string
            {
                return 'manager content';
            }
        };

        /** @var PluginRegister&MockInterface $register */
        $register = m::mock(PluginRegister::class);
        $register->shouldReceive('get')
            ->with('widget/restricted')
            ->andReturn($widget::class);
        $container->instance(PluginRegister::class, $register);
        $container->instance(ContainerContract::class, $container);
        $container->instance(ExceptionHandler::class, m::mock(ExceptionHandler::class));
        $container->instance(Factory::class, m::mock(Factory::class));

        $this->presenter = $presenter;
        $this->seo = $seo;
        $this->widgetParser = $container->make(WidgetParser::class);
    }

    /**
     * test renderer
     */
    public function test_renderer(): void
    {
        $presenter = $this->presenter;
        $seo = $this->seo;
        $widgetParser = $this->widgetParser;

        /** @var ThemeHandler&MockInterface $theme */
        $theme = m::mock('Xpressengine\Theme\ThemeHandler');
        $renderer = new HtmlPresenter(
            $presenter,
            $seo,
            $widgetParser,
            ThemeRenderer::make($theme),
            'name',
            'popup',
        );

        $presenter->shouldReceive('getSkinTargetId')
            ->andReturn('skinTargetId');
        $presenter->shouldReceive('getId')->andReturn('id');
        $presenter->shouldReceive('getIsSettings')->andReturn(true);
        $presenter->shouldReceive('getRenderType')
            ->andReturn(Presenter::RENDER_ALL);

        $presenter->shouldReceive('getData')->andReturn([
            'key1' => 'value1',
            'key2' => [
                'key2-1' => 'value2-1',
                'key2-2' => 'value2-2',
            ],
        ]);

        $presenter->shouldReceive('getShared')->andReturn([]);

        $this->assertEquals('html', $renderer->format());
        $this->assertInstanceOf(
            'Xpressengine\Presenter\Presenter',
            $renderer->getPresenter(),
        );

        $seo->shouldReceive('import');

        /** @var Request&MockInterface $request */
        $request = m::mock('Illuminate\Http\Request');
        /** @var ViewFactory&MockInterface $view */
        $view = m::mock('Illuminate\View\Factory');
        /** @var SkinHandler&MockInterface $skin */
        $skin = m::mock('Xpressengine\Skin\SkinHandler');
        /** @var InstanceConfig&MockInterface $instanceConfig */
        $instanceConfig = m::mock('Xpressengine\Routing\InstanceConfig');

        $instanceConfig->shouldReceive('getInstanceId')->andReturn('a');

        $request->shouldReceive('isMobile')->andReturn(false);

        /** @var View&MockInterface $themeViewInstance */
        $themeViewInstance = m::mock('View', '\Illuminate\View\View');
        $themeViewInstance->shouldReceive('render')
            ->andReturn('theme: <xe-widget id="restricted"/>');
        $themeViewInstance->shouldReceive('with')
            ->once()
            ->with('content', 'content')
            ->andReturnSelf();

        /** @var AbstractTheme&MockInterface $component */
        $component = m::mock(AbstractTheme::class);
        $component->shouldReceive('render')
            ->once()
            ->andReturn($themeViewInstance);

        $themeInstance = new ThemeEntity($component);

        $theme->shouldReceive('resolveAssignedTheme')
            ->once()
            ->andReturn($themeInstance);

        /** @var AbstractSkin&MockInterface $skinInstance */
        $skinInstance = m::mock(\Xpressengine\Skin\Constructs\AbstractSkin::class);
        $skinInstance->shouldReceive('setView')->andReturn($skinInstance);
        $skinInstance->shouldReceive('setData')->andReturn($skinInstance);
        $skinInstance->shouldReceive('render')->andReturn('content');

        $skin->shouldReceive('getAssignedSettings')
            ->andReturn(new \Xpressengine\Skin\SkinEntity($skinInstance));

        /** @var View&MockInterface $viewInstance */
        $viewInstance = m::mock('View', '\Illuminate\View\View');
        $viewInstance->shouldReceive('render')->andReturn('');
        $viewInstance->shouldReceive('with')
            ->once()
            ->with('content', 'theme: manager content')
            ->andReturnSelf();

        $view->shouldReceive('make')->andReturn($viewInstance);

        $presenter->shouldReceive('getViewFactory')->andReturn($view);
        $presenter->shouldReceive('getRequest')->andReturn($request);
        $presenter->shouldReceive('getInstanceConfig')
            ->andReturn($instanceConfig);
        $presenter->shouldReceive('getSkinHandler')->andReturn($skin);
        $presenter->shouldReceive('getThemeHandler')->andReturn($theme);
        $presenter->shouldReceive('getViewFactory')->andReturn($view);

        $presenter->shouldReceive('isWidgetParsing')->andReturn(true);

        /** @var UserInterface&MockInterface $user */
        $user = m::mock(UserInterface::class);
        $user->shouldReceive('getRating')->andReturn(Rating::MANAGER);
        $request->shouldReceive('user')->andReturn($user);

        $events = [];
        $this->events->listen(HtmlRenderingBefore::class, function ($event) use (&$events) {
            $events[] = [
                $event::class,
                $event->view,
                $event->skinTargetId,
            ];
        });

        $this->events->listen(HtmlRenderingAfter::class, function ($event) use (&$events) {
            $events[] = [
                $event::class,
                $event->view,
                $event->skinTargetId,
            ];
        });

        $renderer->render();

        $this->assertSame(
            [
                [
                    HtmlRenderingBefore::class,
                    'id',
                    'skinTargetId',
                ],
                [
                    HtmlRenderingAfter::class,
                    'id',
                    'skinTargetId',
                ],
            ],
            $events,
        );
    }
}
