<?php

/**
 * Class UIObjectViewComponentTest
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

use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\ComponentSlot;
use PHPUnit\Framework\TestCase;
use Xpressengine\UIObject\Blade\UIObjectViewComponent;
use Xpressengine\UIObject\Constructs\AbstractUIObject;

/**
 * Class UIObjectViewComponentTest
 *
 * @category    UIObject
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectViewComponentTest extends TestCase
{
    public function test_ui_object_alias_strips_uio_prefix_from_component_name(): void
    {
        $component = (new UIObjectViewComponent())->withName('uio::formText');

        self::assertSame('formText', $component->uiObjectAlias());
    }

    public function test_ui_object_receives_attribute_bag_and_slot(): void
    {
        $component = (new UIObjectViewComponent())
            ->withName('uio::formText')
            ->withAttributes([
                'required' => true,
                'label' => '제목',
            ]);

        $arguments = $component->uiObjectArguments(new ComponentSlot('hello'));

        self::assertSame('required', $arguments['required']);
        self::assertSame('제목', $arguments['label']);
        self::assertSame('hello', $arguments['slot']);
        self::assertSame('hello', $arguments['content']);
    }

    public function test_render_creates_ui_object_html_from_blade_data(): void
    {
        $app = new Application(sys_get_temp_dir());

        if (! class_exists('XeUI')) {
            class_alias(\App\Facades\XeUI::class, 'XeUI');
        }

        $handler = new class()
        {
            public array $calls = [];

            public function create(string $id, array $arguments = []): AbstractUIObject
            {
                $this->calls[] = [$id, $arguments];

                return new class() extends AbstractUIObject
                {
                    public function __construct()
                    {
                        parent::__construct();

                        $this->template = '<span>ok</span>';
                    }
                };
            }
        };

        $app->instance(\Xpressengine\UIObject\UIObjectHandler::class, $handler);
        Container::setInstance($app);
        Facade::setFacadeApplication($app);

        $component = (new UIObjectViewComponent())
            ->withName('uio::formText')
            ->withAttributes([
                'required' => true,
                'label' => '제목',
            ]);

        $render = $component->render();

        self::assertSame(
            '<span>ok</span>',
            $render([
                'attributes' => new ComponentAttributeBag([
                    'required' => true,
                    'label' => '제목',
                ]),
                '__laravel_slots' => [],
                'slot' => new ComponentSlot('hello'),
            ]),
        );

        self::assertCount(1, $handler->calls);
        self::assertSame('formText', $handler->calls[0][0]);
        self::assertTrue($handler->calls[0][1]['required']);
        self::assertSame('제목', $handler->calls[0][1]['label']);
        self::assertInstanceOf(ComponentSlot::class, $handler->calls[0][1]['slot']);
        self::assertSame('hello', (string) $handler->calls[0][1]['slot']);
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance(null);

        parent::tearDown();
    }
}
