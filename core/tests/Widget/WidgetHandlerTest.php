<?php

/**
 * Class WidgetHandlerTest
 *
 * @category    Support
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Support\Exceptions {
    /**
     * xe_trans
     *
     * @param $message
     * @param $args
     *
     * @return string
     */
    function xe_trans($message, $args)
    {
        return 'translate test code';
    }
}

namespace Xpressengine\Tests\Widget {
    use Illuminate\Container\Container;
    use Illuminate\Contracts\Auth\Guard;
    use Illuminate\Contracts\Debug\ExceptionHandler;
    use Illuminate\Contracts\Support\Renderable;
    use Illuminate\Contracts\View\Factory;
    use Illuminate\Contracts\View\View;
    use Mockery as m;
    use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
    use Mockery\MockInterface;
    use PHPUnit\Framework\TestCase;
    use TypeError;
    use Xpressengine\Plugin\PluginRegister;
    use Xpressengine\Register\Container as Registry;
    use Xpressengine\Skin\SkinHandler;
    use Xpressengine\User\Rating;
    use Xpressengine\User\UserInterface;
    use Xpressengine\Widget\Constructs\AbstractWidget;
    use Xpressengine\Widget\Actions\RenderWidgetAction;
    use Xpressengine\Widget\Actions\SerializeWidgetCodeAction;
    use Xpressengine\Widget\Actions\WidgetErrorResponseAction;
    use Xpressengine\Widget\Exceptions\NotFoundWidgetException;
    use Xpressengine\Widget\Stores\WidgetComponentStore;
    use Xpressengine\Widget\Stores\WidgetErrorDisplayRatingStore;
    use Xpressengine\Widget\WidgetFactory;
    use Xpressengine\Widget\WidgetHandler;
    use Xpressengine\Widget\WidgetXmlSerializer;

    /**
     * Class FakeWidget
     *
     * @category    Support
     * @package     Xpressengine\Tests\Widget
     * @author      XE Developers <developers@xpressengine.com>
     * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
     * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
     * @link        https://www.xpressengine.com/
     */
    class FakeWidget extends AbstractWidget
    {
        /**
         * @var array
         */
        public static array $ratingWhiteList = [
            Rating::SUPER,
            Rating::MANAGER,
            Rating::USER,
        ];

        /**
         * getSettingForm
         *
         * @param array $args
         *
         * @return string
         */
        public function renderSetting(array $args = [])
        {
            return 'fake Setup String';
        }

        /**
         * boot
         *
         * @return void
         */
        public static function boot()
        {
            // TODO: Implement boot() method.
        }

        /**
         * getSettingsURI
         *
         * @return void
         */
        public static function getSettingsURI()
        {
            // TODO: Implement getSettingsURI() method.
        }

        /**
         * render
         *
         * @return mixed
         * @internal param array $args to render parameter array
         */
        public function render()
        {
            /** @var Renderable&MockInterface $dummyView */
            $dummyView = m::mock(Renderable::class);
            $dummyView->shouldReceive('render')
                ->andReturn('fake Render String');

            return $dummyView;
        }

        /**
         * init
         *
         * @return void
         */
        protected function init()
        {
            // TODO: Implement init() method.
        }
    }

    /**
     * Class WidgetHandlerTest
     *
     * @category    Support
     * @package     Xpressengine\Tests\Widget
     * @author      XE Developers <developers@xpressengine.com>
     * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
     * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
     * @link        https://www.xpressengine.com/
     */
    final class WidgetHandlerTest extends TestCase
    {
        use MockeryPHPUnitIntegration;

        private Guard&MockInterface $guard;

        private PluginRegister&MockInterface $register;

        private Factory&MockInterface $factory;

        /**
         * @var string
         */
        private $fakeWidgetClassName = FakeWidget::class;

        private ExceptionHandler&MockInterface $reporter;

        /**
         * testGetClassName
         *
         * @return void
         */
        public function testGetClassName(): void
        {
            $widgetHandler = $this->makeHandler();

            $register = $this->register;
            $register->shouldReceive('get')
                ->once()
                ->with('widget/xpressengine@testWidgetId')
                ->andReturn(FakeWidget::class);

            $widgetClassName = $widgetHandler->getClassName(
                ' /widget//xpressengine@testWidgetId/ '
            );

            $this->assertEquals($this->fakeWidgetClassName, $widgetClassName);
        }

        public function testDisabledSkinDoesNotBreakOtherWidgets(): void
        {
            $widget = new class extends FakeWidget
            {
                public function render()
                {
                    return $this->renderSkin([]);
                }
            };

            $this->register->shouldReceive('get')->andReturn(
                $widget::class,
                $widget::class,
                FakeWidget::class,
            );

            $this->actingAs(Rating::USER);
            $handler = $this->makeHandler();
            $skins = m::mock();
            $skins->shouldReceive('has')
                ->with('disabled')
                ->andReturnFalse();
            $skins->shouldNotReceive('get');

            $this->reporter->shouldNotReceive('report');

            $previous = Container::getInstance();
            $container = new Container;
            $container->instance(SkinHandler::class, $skins);
            Container::setInstance($container);

            try {
                $this->assertSame(
                    '',
                    $handler->render(
                        'first',
                        [
                            '@attributes' => [
                                'skin-id' => 'disabled',
                            ],
                        ],
                    ),
                );
                $this->assertSame('', $handler->render('missing'));
                $this->assertSame('fake Render String', $handler->render('second')->render());
            } finally {
                Container::setInstance($previous);
            }
        }

        /**
         * testRender
         *
         * @return void
         */
        public function testRenderWidget(): void
        {
            $widgetHandler = $this->makeHandler();

            $register = $this->register;
            $register->shouldReceive('get')
                ->andReturn($this->fakeWidgetClassName);

            $this->actingAs(Rating::SUPER);

            $fakeWidgetRenderString = $widgetHandler->render('testWidgetId', []);

            $this->assertInstanceOf(Renderable::class, $fakeWidgetRenderString);
            $this->assertSame('fake Render String', $fakeWidgetRenderString->render());
        }

        /**
         * testRenderNoGuard
         *
         * @return void
         */
        public function testRenderNoGuard(): void
        {
            $widgetHandler = $this->makeHandler();

            $register = $this->register;
            $register->shouldReceive('get')
                ->andReturn($this->fakeWidgetClassName);

            $this->actingAs(Rating::GUEST);

            $fakeWidgetRenderString = $widgetHandler->render('testWidgetId', []);

            $this->assertEquals('', $fakeWidgetRenderString);
        }

        /**
         * testRenderShowsErrorsToSuperuser
         *
         * @return void
         */
        public function testRenderShowsErrorsToSuperuser(): void
        {
            $widgetHandler = $this->makeHandler();

            $register = $this->register;
            $register->shouldReceive('get')->andReturn(null);

            $this->actingAs(Rating::SUPER);

            $view = $this->factory;
            $view->shouldReceive('make')->andReturn($view);
            $view->shouldReceive('render')
                ->andReturn('widget error occur!');

            $this->assertEquals(
                'widget error occur!',
                $this->renderMissingWidget($widgetHandler)
            );
        }

        /**
         * testRenderHidesErrorsFromGuests
         *
         * @return void
         */
        public function testRenderHidesErrorsFromGuests(): void
        {
            $widgetHandler = $this->makeHandler();

            $register = $this->register;
            $register->shouldReceive('get')->andReturn(null);

            $this->actingAs(Rating::GUEST);

            $this->assertEquals('', $this->renderMissingWidget($widgetHandler));
        }

        /**
         * testSetUp
         *
         * @return void
         */
        public function testSetUpWidget(): void
        {
            $widgetHandler = $this->makeHandler();

            $register = $this->register;
            $register->shouldReceive('get')
                ->andReturn($this->fakeWidgetClassName);

            $fakeWidgetSetupString = $widgetHandler->setup('testWidgetId');

            $this->assertEquals('fake Setup String', $fakeWidgetSetupString);
        }

        /**
         * testSetupRejectsMissingWidget
         *
         * @return void
         */
        public function testSetupRejectsMissingWidget(): void
        {
            $this->expectException(NotFoundWidgetException::class);

            $widgetHandler = $this->makeHandler();

            $register = $this->register;
            $register->shouldReceive('get')->andReturn(null);

            $widgetHandler->setup('testWidgetId');
        }

        /**
         * testGetAll
         *
         * @return void
         */
        public function testListWidgets(): void
        {
            $widgetHandler = $this->makeHandler();

            $register = $this->register;
            $register->shouldReceive('get')->with('widget')->andReturn([
                'sample' => ' \\'.FakeWidget::class,
                'widget/invalid' => Container::class,
                'widget/missing' => 'MissingWidget',
                'widget' => FakeWidget::class,
                FakeWidget::class,
            ]);

            $this->assertSame(['widget/sample' => FakeWidget::class], $widgetHandler->getAll());
        }

        /**
         * testGetAllWithFilter
         *
         * @return void
         */
        public function testWidgetTypeErrorsAreReportedAndRenderingContinues(): void
        {
            $broken = new class extends FakeWidget
            {
                public function render()
                {
                    throw new TypeError('broken widget');
                }
            };
            $this->register->shouldReceive('get')
                ->andReturn($broken::class, FakeWidget::class);

            $this->actingAs(Rating::SUPER);

            /** @var View&MockInterface $view */
            $view = m::mock(View::class);
            $view->shouldReceive('render')
                ->andReturn('<p>widget error</p>');

            $this->factory->shouldReceive('make')->with(
                'widget.error',
                ['message' => 'broken widget'],
            )->andReturn($view);

            $this->reporter->shouldReceive('report')
                ->once()
                ->with(m::type(TypeError::class));

            $handler = $this->makeHandler();

            $this->assertSame('<p>widget error</p>', $handler->render('broken'));
            $this->assertSame('fake Render String', $handler->render('healthy')->render());
        }

        public function testGetAllWithFilter()
        {
            $widgetHandler = $this->makeHandler();

            $register = $this->register;
            $register->shouldReceive('get')
                ->andReturn(['sample' => FakeWidget::class]);

            $filter = static fn (string $class): bool => $class !== FakeWidget::class;

            $fakeWidgets = $widgetHandler->getAll($filter);

            $this->assertEquals([], $fakeWidgets);
        }

        /**
         * testGetGeneratedCode
         *
         * @return void
         */
        public function testGetGeneratedCode(): void
        {
            $widgetHandler = $this->makeHandler();

            $id = 'fakeWidgetId';

            $this->guard->shouldReceive('user')->once()->andReturnNull();

            $inputs = [
                'args1' => 'value1',
                'args2' => 'value2',
                'args3' => 'value3',
            ];

            $this->register->shouldReceive('get')
                ->with('widget/'.$id)
                ->andReturn($this->fakeWidgetClassName);

            $resultString = $widgetHandler->generateCode($id, $inputs);

            $expected = '<xe-widget><args1>value1</args1><args2>value2</args2><args3>value3</args3></xe-widget>';

            $this->assertEquals($expected, $resultString);
        }

        /**
         * setUp
         *
         * @return void
         */
        public function setUp(): void
        {
            $this->register = m::mock(PluginRegister::class);
            $this->guard = m::mock(Guard::class);
            $this->factory = m::mock(Factory::class);
            $this->reporter = m::mock(ExceptionHandler::class);
        }

        public function testSerializationFailureUsesTheOriginalUserAndReportsOnce(): void
        {
            $widget = new class extends FakeWidget
            {
                public function resolveSetting(array $inputs = []): array
                {
                    throw new TypeError('invalid settings');
                }
            };

            $this->register->shouldReceive('get')
                ->with('widget/broken')
                ->andReturn($widget::class);

            /** @var UserInterface&MockInterface $manager */
            $manager = m::mock(UserInterface::class);
            $manager->shouldReceive('getRating')
                ->andReturn(Rating::MANAGER);
            $this->guard->shouldReceive('user')
                ->once()
                ->andReturn($manager);

            $this->reporter->shouldReceive('report')
                ->once()
                ->with(m::type(TypeError::class));

            /** @var View&MockInterface $view */
            $view = m::mock(View::class);
            $view->shouldReceive('render')->andReturn('invalid widget');

            $this->factory
                ->shouldReceive('make')
                ->with('widget.error', ['message' => 'invalid settings'])
                ->andReturn($view);

            $this->assertSame(
                'invalid widget',
                $this->makeHandler()->generateCode('broken', [])
            );
        }

        private function actingAs(string $rating): void
        {
            /** @var UserInterface&MockInterface $user */
            $user = m::mock(UserInterface::class);
            $user->shouldReceive('getRating')->andReturn($rating);
            $this->guard->shouldReceive('user')->andReturn($user);
        }

        private function makeHandler(): WidgetHandler
        {
            $factory = new WidgetFactory(
                new WidgetComponentStore($this->register),
                new Container
            );
            $serializer = new WidgetXmlSerializer;

            return new WidgetHandler(
                $factory,
                new RenderWidgetAction($factory),
                new SerializeWidgetCodeAction($factory, $serializer),
                new WidgetErrorResponseAction($this->reporter, $this
                    ->factory, new WidgetErrorDisplayRatingStore(new Registry)),
                $serializer,
                $this->guard,
            );
        }

        private function renderMissingWidget(WidgetHandler $widgetHandler)
        {
            $this->reporter->shouldReceive('report')
                ->once()
                ->with(m::type(NotFoundWidgetException::class));

            return $widgetHandler->render('testWidgetId');
        }
    }
}
