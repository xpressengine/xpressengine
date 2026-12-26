<?php

/**
 * Class AbstractSkinTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Skin;

use BadMethodCallException;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\Events\SkinRenderingAfter;
use Xpressengine\Skin\Events\SkinRenderingBefore;
use Xpressengine\Skin\Renderers\SkinMethodResolver;

/**
 * Class AbstractSkinTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class AbstractSkinTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var array<int, string>
     */
    private array $events = [];

    public function test_legacy_class_alias_is_available(): void
    {
        $legacyClass = \Xpressengine\Skin\AbstractSkin::class;

        $this->assertTrue(class_exists($legacyClass));
        $this->assertTrue(is_subclass_of($legacyClass, AbstractSkin::class));
    }

    public function test_set_data()
    {
        $skin = new TestSkin();
        $data = 'data';
        $skin = $skin->setData($data);

        $skin->setView('data');

        $this->assertEquals($data, $skin->render());
    }

    public function test_setting()
    {
        $config = 'config';
        $skin = new TestSkin($config);

        $this->assertEquals($config, $skin->setting());

        $skin->setting(['name' => 'config2']);

        $this->assertEquals(['name' => 'config2'], $skin->setting());
    }

    public function test_constructor_accepts_render_resolver(): void
    {
        $resolver = new SkinMethodResolver();
        $skin = new TestSkin(null, $resolver);

        $this->assertSame($resolver, $skin->getRenderMethodResolver());
    }

    public function test_render()
    {
        $skin = new TestSkin();
        $skin->setView('board.list');

        $this->assertEquals('boardList', $skin->render());
    }

    public function test_render_dispatches_before_and_after_events(): void
    {
        $skin = new TestSkin();
        $skin->setView('board.list');

        $this->assertSame('boardList', $skin->render());

        $this->assertSame(
            [
                SkinRenderingBefore::class,
                SkinRenderingAfter::class,
            ],
            $this->events,
        );
    }

    public function test_render_throws_when_view_is_missing(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('Skin view is not defined.');

        $skin = new TestSkin();
        $skin->render();
    }

    public function test_unsupported_view_characters_throw(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('contains unsupported characters');

        $skin = new TestSkin();
        $skin->setView('board<script>');
        $skin->render();
    }

    public function test_rejects_views_mapped_to_base_helpers(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('does not resolve to an invokable render method');

        $skin = new TestSkin();
        $skin->setView('setting');
        $skin->render();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $container = new Application(dirname(__DIR__, 3));
        $events = new Dispatcher($container);

        $container->instance('app', $container);
        $container->instance('events', $events);
        Facade::setFacadeApplication($container);

        foreach ([SkinRenderingBefore::class, SkinRenderingAfter::class] as $eventClass) {
            $events->listen($eventClass, function (object $event): void {
                $this->events[] = $event::class;
            });
        }
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);

        parent::tearDown();
    }
}

/**
 * Class TestSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TestSkin extends AbstractSkin
{
    protected static $id = 'test.skin';

    protected static bool $supportDesktop = true;

    protected static bool $supportMobile = true;

    public static function getScreenshot()
    {
        return 'screenshot';
    }

    /**
     * get settings uri
     *
     * @return string|null
     */
    public static function getSettingsURI()
    {
        return 'http://foo.bar';
    }

    public function getRenderMethodResolver(): SkinMethodResolver
    {
        return $this->renderMethodResolver;
    }

    protected function boardList()
    {
        return 'boardList';
    }

    protected function data()
    {
        return $this->data;
    }
}
