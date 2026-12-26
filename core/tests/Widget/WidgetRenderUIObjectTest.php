<?php

/**
 * Class WidgetRenderUIObjectTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Widget;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Actions\RenderWidgetAction;
use Xpressengine\Widget\Components\UIObjects\WidgetRenderUIObject;
use Xpressengine\Widget\Constructs\AbstractWidget;
use Xpressengine\Widget\Consts\WidgetAttribute;
use Xpressengine\Widget\Stores\WidgetComponentStore;
use Xpressengine\Widget\WidgetFactory;

/**
 * Class WidgetRenderUIObjectTest
 *
 * @category    Widget
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetRenderUIObjectTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private PluginRegister&MockInterface $pluginRegister;

    private Container&MockInterface $container;

    private AuthFactory&MockInterface $authFactory;

    private Guard&MockInterface $guard;

    private UserInterface&MockInterface $user;

    public function test_builds_attributes_from_top_level_input(): void
    {
        $arguments = [
            'id' => 'widget/xpressengine@welcomeMessage',
            'title' => '환영 위젯',
            'skin-id' => 'widget/xpressengine@welcomeMessage/skin/xpressengine@default',
            'body' => 'hello',
            'take' => 5,
            'activate' => 'hidden',
            'attributes' => [
                'id' => 'legacy',
            ],
            'data' => [
                'body' => 'legacy',
            ],
            '@attributes' => [
                'skin-id' => 'legacy',
            ],
            'widgetId' => 'legacy.widget',
            'widget_id' => 'legacy_widget',
        ];

        /** @var Mockery\Expectation $pluginExpectation */
        $pluginExpectation = $this->pluginRegister->shouldReceive('get');
        $pluginExpectation
            ->once()
            ->with('widget/xpressengine@welcomeMessage')
            ->andReturn(WidgetRenderUIObjectFakeWidget::class);

        /** @var Mockery\Expectation $containerExpectation */
        $containerExpectation = $this->container->shouldReceive('make');
        $containerExpectation
            ->once()
            ->withArgs(function (string $widgetClass, array $parameters): bool {
                self::assertSame(WidgetRenderUIObjectFakeWidget::class, $widgetClass);

                $payload = $parameters['config'] ?? null;

                self::assertSame(
                    [
                        'body' => 'hello',
                        'take' => 5,
                        'attributes' => [
                            'id' => 'legacy',
                        ],
                        'data' => [
                            'body' => 'legacy',
                        ],
                        WidgetAttribute::ROOT => [
                            WidgetAttribute::ID => 'widget/xpressengine@welcomeMessage',
                            WidgetAttribute::TITLE => '환영 위젯',
                            WidgetAttribute::SKIN_ID => 'widget/xpressengine@welcomeMessage/skin/xpressengine@default',
                            WidgetAttribute::ACTIVATE => WidgetAttribute::ACTIVATE,
                        ],
                        'widgetId' => 'legacy.widget',
                        'widget_id' => 'legacy_widget',
                    ],
                    $payload,
                );

                return true;
            })
            ->andReturn(new WidgetRenderUIObjectFakeWidget());

        $widgetRenderUIObject = new WidgetRenderUIObject(
            new RenderWidgetAction($this->makeWidgetFactory()),
            $this->authFactory,
            $arguments,
        );

        self::assertSame('rendered', $widgetRenderUIObject->render());
    }

    public function test_widget_attributes_include_array_locale(): void
    {
        /** @var Mockery\Expectation $pluginExpectation */
        $pluginExpectation = $this->pluginRegister->shouldReceive('get');
        $pluginExpectation
            ->once()
            ->with('widget/sample')
            ->andReturn(WidgetRenderUIObjectFakeWidget::class);

        /** @var Mockery\Expectation $containerExpectation */
        $containerExpectation = $this->container->shouldReceive('make');
        $containerExpectation
            ->once()
            ->withArgs(function (string $widgetClass, array $parameters): bool {
                self::assertSame(WidgetRenderUIObjectFakeWidget::class, $widgetClass);

                $payload = $parameters['config'] ?? null;

                self::assertSame(
                    [
                        'en',
                        'ko',
                    ],
                    $payload[WidgetAttribute::ROOT][WidgetAttribute::LOCALE] ?? null,
                );

                return true;
            })
            ->andReturn(new WidgetRenderUIObjectFakeWidget());

        $widgetRenderUIObject = new WidgetRenderUIObject(
            new RenderWidgetAction($this->makeWidgetFactory()),
            $this->authFactory,
            [
                'id' => 'widget/sample',
                'title' => '샘플',
                'skin-id' => 'widget/sample/skin/default',
                'locale' => [
                    'en',
                    'ko',
                ],
                'body' => 'content',
            ],
        );

        self::assertSame('rendered', $widgetRenderUIObject->render());
    }

    public function test_rejects_missing_or_blank_metadata(): void
    {
        $this->pluginRegister->shouldNotReceive('get');

        $this->container->shouldNotReceive('make');

        foreach ([
            [
                'title' => 'title',
                'skin-id' => 'widget/sample/skin/default',
            ],
            [
                'id' => 'widget/sample',
                'skin-id' => 'widget/sample/skin/default',
            ],
            [
                'id' => 'widget/sample',
                'title' => 'title',
            ],
            [
                'id' => ' ',
                'title' => 'title',
                'skin-id' => 'widget/sample/skin/default',
            ],
            [
                'id' => 'widget/sample',
                'title' => '',
                'skin-id' => 'widget/sample/skin/default',
            ],
            [
                'id' => 'widget/sample',
                'title' => 'title',
                'skin-id' => ' ',
            ],
        ] as $arguments) {
            $uiObject = new WidgetRenderUIObject(
                new RenderWidgetAction($this->makeWidgetFactory()),
                $this->authFactory,
                $arguments,
            );

            try {
                $uiObject->render();

                self::fail('Expected InvalidArgumentException was not thrown.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame(
                    'WidgetRenderUIObject requires non-empty top-level id, title, and skin-id arguments.',
                    $exception->getMessage(),
                );
            }
        }
    }

    public function test_rejects_legacy_only_input(): void
    {
        $this->pluginRegister->shouldNotReceive('get');

        $this->container->shouldNotReceive('make');

        $widgetRenderUIObject = new WidgetRenderUIObject(
            new RenderWidgetAction($this->makeWidgetFactory()),
            $this->authFactory,
            [
                'attributes' => [
                    'id' => 'widget/legacy',
                    'title' => 'legacy title',
                    'skin-id' => 'widget/legacy/skin/default',
                ],
                'data' => [
                    'body' => 'legacy body',
                ],
                '@attributes' => [
                    'id' => 'widget/legacy',
                ],
                'widgetId' => 'widget/legacy',
                'widget_id' => 'widget/legacy',
            ],
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'WidgetRenderUIObject requires non-empty top-level id, title, and skin-id arguments.',
        );

        $widgetRenderUIObject->render();
    }

    protected function setUp(): void
    {
        parent::setUp();

        /** @var PluginRegister&MockInterface $pluginRegister */
        $pluginRegister = Mockery::mock(PluginRegister::class);
        $this->pluginRegister = $pluginRegister;

        /** @var Container&MockInterface $container */
        $container = Mockery::mock(Container::class);
        $this->container = $container;

        /** @var AuthFactory&MockInterface $authFactory */
        $authFactory = Mockery::mock(AuthFactory::class);
        $this->authFactory = $authFactory;

        /** @var Guard&MockInterface $guard */
        $guard = Mockery::mock(Guard::class);
        $this->guard = $guard;

        /** @var UserInterface&MockInterface $user */
        $user = Mockery::mock(UserInterface::class);
        $this->user = $user;

        $this->authFactory->shouldReceive('guard')
            ->andReturn($this->guard);

        $this->guard->shouldReceive('user')->andReturn($this->user);

        $this->user->shouldReceive('getRating')->andReturn(Rating::SUPER);
    }

    private function makeWidgetFactory(): WidgetFactory
    {
        return new WidgetFactory(
            new WidgetComponentStore($this->pluginRegister),
            $this->container,
        );
    }
}

/**
 * Class WidgetRenderUIObjectFakeWidget
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Widget
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetRenderUIObjectFakeWidget extends AbstractWidget
{
    /**
     * @var array<int, string>
     */
    public static array $ratingWhiteList = [Rating::SUPER];

    public function render(): string
    {
        return 'rendered';
    }
}
