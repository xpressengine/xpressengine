<?php

/**
 * Class RenderUIObjectActionTest
 *
 * @category    UIObject
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\UIObject;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\AppConfig\Stores\DebugConfigStore;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Register\Container as RegisterContainer;
use Xpressengine\UIObject\Actions\RenderUIObjectAction;
use Xpressengine\UIObject\Actions\UIObjectErrorResponseAction;
use Xpressengine\UIObject\Exceptions\InvalidUIObjectClassException;
use Xpressengine\UIObject\Stores\UIObjectAliasStore;
use Xpressengine\UIObject\Stores\UIObjectComponentStore;
use Xpressengine\UIObject\Stores\UIObjectErrorDisplayRatingStore;
use Xpressengine\UIObject\UIObjectFactory;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class RenderUIObjectActionTest
 *
 * @category    UIObject
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RenderUIObjectActionTest extends TestCase
{
    public function test_render_returns_ui_object_html_string(): void
    {
        $action = $this->makeAction(debug: false);

        $html = $action->render('uiobject|xpressengine@test', ['label' => 'name']);

        $this->assertSame('<div>template</div>', $html->toHtml());
    }

    public function test_missing_ui_object_renders_empty_outside_debug(): void
    {
        $action = $this->makeAction(debug: false);

        $html = $action->render('missing');

        $this->assertSame('', $html->toHtml());
    }

    public function test_debug_shows_missing_ui_object_message(): void
    {
        $action = $this->makeAction(debug: true);

        $html = $action->render('missing');

        $this->assertSame('UI오브젝트[missing]를 찾을 수 없습니다', $html->toHtml());
    }

    public function test_debug_hides_missing_ui_object_from_guests(): void
    {
        $action = $this->makeAction(
            debug: true,
            rating: Rating::GUEST,
        );

        $html = $action->render('missing');

        $this->assertSame('', $html->toHtml());
    }

    public function test_render_uses_configured_error_display_rating(): void
    {
        $action = $this->makeAction(
            debug: true,
            rating: Rating::USER,
            configuredDisplayRatings: [Rating::USER],
        );

        $html = $action->render('missing');

        $this->assertSame('UI오브젝트[missing]를 찾을 수 없습니다', $html->toHtml());
    }

    public function test_render_rethrows_non_not_found_exceptions(): void
    {
        $action = $this->makeAction(debug: true);

        $this->expectException(InvalidUIObjectClassException::class);

        $action->render('uiobject|xpressengine@invalid');
    }

    public function test_uio_helper_delegates_to_render_action(): void
    {
        $container = new Container();
        $container->instance(RenderUIObjectAction::class, $this->makeAction(debug: false));
        Container::setInstance($container);

        $html = \uio('uiobject|xpressengine@test');

        $this->assertSame('<div>template</div>', $html->toHtml());
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }

    /**
     * @param array<array-key, mixed> $configuredDisplayRatings
     */
    private function makeAction(
        bool $debug,
        string $rating = Rating::SUPER,
        array $configuredDisplayRatings = [],
    ): RenderUIObjectAction {
        $this->setDebugConfig($debug);

        $uiObjectAliasStore = new UIObjectAliasStore();
        $uiObjectComponentStore = new UIObjectComponentStore($this->pluginRegister());

        return new RenderUIObjectAction(
            new UIObjectFactory(
                $uiObjectAliasStore,
                $uiObjectComponentStore,
                new Container(),
            ),
            new UIObjectErrorResponseAction(
                new UIObjectErrorDisplayRatingStore(
                    new RegisterContainer(),
                    $configuredDisplayRatings,
                ),
                $this->guardForRating($rating),
            ),
        );
    }

    private function guardForRating(string $rating): Guard
    {
        $user = $this->createStub(UserInterface::class);
        $user->method('getRating')->willReturn($rating);

        $guard = $this->createStub(Guard::class);
        $guard->method('user')->willReturn($user);

        return $guard;
    }

    private function setDebugConfig(bool $debug): void
    {
        $container = new \Illuminate\Foundation\Application(dirname(__DIR__, 3));
        $container->instance(
            DebugConfigStore::class,
            new DebugConfigStore(new Repository([
                'app' => [
                    'debug' => $debug,
                ],
            ])),
        );

        Container::setInstance($container);
        Facade::setFacadeApplication($container);
    }

    private function pluginRegister(): PluginRegister
    {
        $pluginRegister = new class() extends PluginRegister
        {
            public function __construct()
            {
            }

            public function get($id)
            {
                return match ($id) {
                    'uiobject|xpressengine@test' => RenderUIObjectActionStub::class,
                    'uiobject|xpressengine@invalid' => RuntimeException::class,
                    default => null,
                };
            }
        };

        return $pluginRegister;
    }
}

/**
 * Class RenderUIObjectActionStub
 *
 * @category    Tests
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RenderUIObjectActionStub extends \Xpressengine\UIObject\AbstractUIObject
{
    protected string $template = '<div>template</div>';
}
