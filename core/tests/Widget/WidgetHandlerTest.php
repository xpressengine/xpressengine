<?php

/**
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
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
    use Illuminate\Contracts\Debug\ExceptionHandler;
    use Mockery as m;
    use PHPUnit\Framework\TestCase;

    use Xpressengine\Skin\Exceptions\SkinNotFoundException;
    use Xpressengine\User\Rating;
    use Xpressengine\Widget\AbstractWidget;
    use Xpressengine\Widget\Exceptions\NotFoundWidgetException;
    use Xpressengine\Widget\WidgetHandler;

    /**
     * Class FakeWidget
     *
     * @package Xpressengine\Tests\Widget
     */
    class FakeWidget extends AbstractWidget
    {
        /**
         * @var array
         */
        public static $ratingWhiteList = [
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
            $dummyView = m::mock('Illuminate\Contracts\Support\Renderable');
            $dummyView->shouldReceive('render')->andReturn('fake Render String');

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
     * @package Xpressengine\Tests\Widget
     */
    class WidgetHandlerTest extends TestCase
    {
        /**
         * @var \Mockery\MockInterface $guard
         */
        protected $guard;

        /**
         * @var \Mockery\MockInterface $register
         */
        protected $register;

        /**
         * @var \Mockery\MockInterface $register
         */
        protected $factory;

        /**
         * @var string
         */
        private $fakeWidgetClassName = 'Xpressengine\Tests\Widget\FakeWidget';

        /**
         * tearDown
         *
         * @return void
         */
        public function tearDown(): void
        {
            m::close();
        }

        /**
         * testGetClassName
         *
         * @return void
         */
        public function testGetClassName()
        {
            $widgetHandler = new WidgetHandler($this->register, $this->guard, $this->factory, false);

            $register = $this->register;
            $register->shouldReceive('get')->andReturn($this->fakeWidgetClassName);

            $mockUser = m::mock('Xpressengine\User\UserInterface');
            $mockUser->shouldReceive('getRating')->andReturn('super');

            $guard = $this->guard;
            $guard->shouldReceive('user')->andReturn($mockUser);

            $widgetClassName = $widgetHandler->getClassName('widget/xpressengine@testWidgetId');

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

            $this->register->shouldReceive('get')->andReturn(FakeWidget::class, $widget::class, FakeWidget::class);
            $this->guard->shouldReceive('user->getRating')->andReturn(Rating::USER);
            $handler = new WidgetHandler($this->register, $this->guard, $this->factory, false);
            $skins = m::mock();
            $skins->shouldReceive('has')->with('disabled')->andReturnFalse();
            $skins->shouldReceive('get')->with(null, m::type('array'))->andReturnNull();
            $reporter = m::mock(ExceptionHandler::class);
            $reporter->shouldReceive('report')->once()->with(m::type(SkinNotFoundException::class));

            $previous = Container::getInstance();
            $container = new Container;
            $container->instance('xe.skin', $skins);
            $translator = m::mock();
            $translator->shouldReceive('get')->with('xe::widgetSkinUnavailable', [], null)->andReturn('Widget unavailable');
            $container->instance('xe.translator', $translator);
            $container->instance(ExceptionHandler::class, $reporter);
            Container::setInstance($container);

            try {
                $this->assertSame('Widget unavailable', $handler->render('first', ['@attributes' => ['skin-id' => 'disabled']]));
                $this->assertSame('', $handler->render('missing'));
                $this->assertSame('fake Render String', $handler->render('second'));
            } finally {
                Container::setInstance($previous);
            }
        }

        /**
         * testRender
         *
         * @return void
         */
        public function testRender()
        {
            $widgetHandler = new WidgetHandler($this->register, $this->guard, $this->factory, false);

            $register = $this->register;
            $register->shouldReceive('get')->andReturn($this->fakeWidgetClassName);

            $mockUser = m::mock('Xpressengine\User\UserInterface');
            $mockUser->shouldReceive('getRating')->andReturn('super');

            $guard = $this->guard;
            $guard->shouldReceive('user')->andReturn($mockUser);

            $fakeWidgetRenderString = $widgetHandler->render('testWidgetId', []);

            $this->assertEquals('fake Render String', $fakeWidgetRenderString);
        }

        /**
         * testRenderNoGuard
         *
         * @return void
         */
        public function testRenderNoGuard()
        {
            $widgetHandler = new WidgetHandler($this->register, $this->guard, $this->factory, false);

            $register = $this->register;
            $register->shouldReceive('get')->andReturn($this->fakeWidgetClassName);

            $mockUser = m::mock('Xpressengine\User\UserInterface');
            $mockUser->shouldReceive('getRating')->andReturn('guest');

            $guard = $this->guard;
            $guard->shouldReceive('user')->andReturn($mockUser);

            $fakeWidgetRenderString = $widgetHandler->render('testWidgetId', []);

            $this->assertEquals('', $fakeWidgetRenderString);
        }

        /**
         * testRenderExceptionOccurOnSuper
         *
         * @return void
         */
        public function testRenderExceptionOccurOnSuper()
        {
            $widgetHandler = new WidgetHandler($this->register, $this->guard, $this->factory, false);

            $register = $this->register;
            $register->shouldReceive('get')->andReturn(null);

            $mockUser = m::mock('Xpressengine\User\UserInterface');
            $mockUser->shouldReceive('getRating')->andReturn('super');

            $guard = $this->guard;
            $guard->shouldReceive('user')->andReturn($mockUser);

            $view = $this->factory;
            $view->shouldReceive('make')->andReturn($view);
            $view->shouldReceive('render')->andReturn('widget error occur!');

            $this->assertEquals('widget error occur!', $this->renderMissingWidget($widgetHandler));
        }

        /**
         * testRenderExceptionOccurOnGuest
         *
         * @return void
         */
        public function testRenderExceptionOccurOnGuest()
        {
            $widgetHandler = new WidgetHandler($this->register, $this->guard, $this->factory, false);

            $register = $this->register;
            $register->shouldReceive('get')->andReturn(null);

            $mockUser = m::mock('Xpressengine\User\UserInterface');
            $mockUser->shouldReceive('getRating')->andReturn('guest');

            $guard = $this->guard;
            $guard->shouldReceive('user')->andReturn($mockUser);

            $this->assertEquals('', $this->renderMissingWidget($widgetHandler));
        }

        /**
         * testSetUp
         *
         * @return void
         */
        public function testSetup()
        {
            $widgetHandler = new WidgetHandler($this->register, $this->guard, $this->factory, false);

            $register = $this->register;
            $register->shouldReceive('get')->andReturn($this->fakeWidgetClassName);

            $fakeWidgetSetupString = $widgetHandler->setup('testWidgetId');

            $this->assertEquals('fake Setup String', $fakeWidgetSetupString);

        }

        /**
         * testSetUpFail
         *
         * @return void
         */
        public function testSetUpFail()
        {
            $this->expectException(\Xpressengine\Widget\Exceptions\NotFoundWidgetException::class);
            $widgetHandler = new WidgetHandler($this->register, $this->guard, $this->factory, false);

            $register = $this->register;
            $register->shouldReceive('get')->andReturn(null);

            $fakeWidgetSetupString = $widgetHandler->setup('testWidgetId');

        }

        /**
         * testGetAll
         *
         * @return void
         */
        public function testGetAll()
        {
            $widgetHandler = new WidgetHandler($this->register, $this->guard, $this->factory, false);

            $register = $this->register;
            $register->shouldReceive('get')->andReturn(['FakeWidget']);

            $fakeWidgets = $widgetHandler->getAll();

            $this->assertEquals(['FakeWidget'], $fakeWidgets);
        }

        /**
         * testGetAllWithFilter
         *
         * @return void
         */
        public function testWidgetTypeErrorsAreReportedWithoutBreakingSubsequentWidgets(): void
        {
            $broken = new class extends FakeWidget {
                public function render()
                {
                    throw new \TypeError('broken widget');
                }
            };
            $this->register->shouldReceive('get')->andReturn($broken::class, FakeWidget::class);
            $user = m::mock(\Xpressengine\User\UserInterface::class);
            $user->shouldReceive('getRating')->andReturn(Rating::SUPER);
            $this->guard->shouldReceive('user')->andReturn($user);
            $view = m::mock(\Illuminate\Contracts\View\View::class);
            $view->shouldReceive('render')->andReturn('<p>widget error</p>');
            $this->factory->shouldReceive('make')->with('widget.error', ['message' => 'broken widget'])->andReturn($view);
            $reporter = m::mock(ExceptionHandler::class);
            $reporter->shouldReceive('report')->once()->with(m::type(\TypeError::class));
            $container = new Container;
            $container->instance(ExceptionHandler::class, $reporter);
            $previous = Container::getInstance();
            Container::setInstance($container);

            try {
                $handler = new WidgetHandler($this->register, $this->guard, $this->factory, false);
                $this->assertSame('<p>widget error</p>', $handler->render('broken'));
                $this->assertSame('fake Render String', $handler->render('healthy'));
            } finally {
                Container::setInstance($previous);
            }
        }

        public function testGetAllWithFilter()
        {
            $widgetHandler = new WidgetHandler($this->register, $this->guard, $this->factory, false);

            $register = $this->register;
            $register->shouldReceive('get')->andReturn(['Xpressengine\Tests\Widget\FakeWidget']);

            $filter = function ($widgetClassname) {
                return false;
            };

            $fakeWidgets = $widgetHandler->getAll($filter);

            $this->assertEquals([], $fakeWidgets);
        }

        /**
         * testGetGeneratedCode
         *
         * @return void
         */
        public function testGetGeneratedCode()
        {
            $widgetHandler = new WidgetHandler($this->register, $this->guard, $this->factory, false);

            $id = 'fakeWidgetId';

            $inputs = [
                'args1' => 'value1',
                'args2' => 'value2',
                'args3' => 'value3',
            ];

            $this->register->shouldReceive('get')->with('widget/'.$id)->andReturn($this->fakeWidgetClassName);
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
            $registerMock = m::mock('Xpressengine\Plugin\PluginRegister');
            $guardMock = m::mock('Xpressengine\User\GuardInterface');
            $factoryMock = m::mock('Illuminate\Contracts\View\Factory');

            $this->register = $registerMock;
            $this->guard = $guardMock;
            $this->factory = $factoryMock;
        }

        private function renderMissingWidget(WidgetHandler $widgetHandler)
        {
            $reporter = m::mock(ExceptionHandler::class);
            $reporter->shouldReceive('report')->once()->with(m::type(NotFoundWidgetException::class));
            $container = new Container;
            $container->instance(ExceptionHandler::class, $reporter);
            $previous = Container::getInstance();
            Container::setInstance($container);

            try {
                return $widgetHandler->render('testWidgetId', []);
            } finally {
                Container::setInstance($previous);
            }
        }
    }

}
