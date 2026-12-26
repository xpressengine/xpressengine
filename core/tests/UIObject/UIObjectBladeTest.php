<?php

/**
 * Class UIObjectBladeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\UIObject;

use App\Facades\XeUI;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Facade;
use Illuminate\View\ViewServiceProvider;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\UIObject\Blade\UIObjectBladeBridge;
use Xpressengine\UIObject\Stores\UIObjectAliasStore;
use Xpressengine\UIObject\Stores\UIObjectComponentStore;
use Xpressengine\UIObject\UIObjectFactory;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class UIObjectBladeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UIObjectBladeTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_aliases_render_boolean_attributes_and_slots(): void
    {
        class_alias(XeUI::class, 'XeUI');

        $previousContainer = Container::getInstance();
        $previousFacade = Facade::getFacadeApplication();
        $resolved = new ReflectionProperty(Facade::class, 'resolvedInstance');
        $previousResolved = $resolved->getValue();
        $directory = sys_get_temp_dir().'/xe-uio-'.bin2hex(random_bytes(8));
        $files = new Filesystem();
        $files->makeDirectory($directory, 0755, true);

        try {
            $app = new Application(dirname(__DIR__, 3));
            $app->instance('config', new Repository([
                'view' => [
                    'paths' => [
                        $directory,
                    ],
                    'compiled' => $directory,
                ],
            ]));

            $app->instance('files', $files);
            $app->register(ViewServiceProvider::class);
            Container::setInstance($app);
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($app);

            /** @var PluginRegister&MockInterface $register */
            $register = Mockery::mock(PluginRegister::class);
            $register->shouldReceive('get')
                ->with('uiobject/test@button')
                ->andReturn(BladeButton::class);

            $events = new Dispatcher($app);
            $aliases = new UIObjectAliasStore(['formButton' => 'test@button']);
            $components = new UIObjectComponentStore($register);
            $handler = new UIObjectHandler(
                $aliases,
                $components,
                new UIObjectFactory($aliases, $components, $app),
                $events,
            );

            $app->instance(UIObjectHandler::class, $handler);

            $bridge = new UIObjectBladeBridge();
            $bridge->registerAlias('formButton');
            $events->subscribe($bridge);

            $html = Blade::render(
                '<x-uio-form-button required :disabled="false" name="go">Hello <b>XE</b></x-uio-form-button>',
            );

            $this->assertSame(
                '<button required name="go">Hello <b>XE</b></button>',
                trim($html),
            );
            $this->assertSame(
                '<button name="go"><b>raw</b></button>',
                trim(Blade::render(
                    '{{ $handler->create("formButton", ["name" => "go", "content" => "<b>raw</b>"]) }}',
                    ['handler' => $handler],
                )),
            );

            $handler->setAlias('laterButton', 'test@button');

            $this->assertSame(
                '<button name="later">Late</button>',
                trim(Blade::render('<x-uio-later-button name="later">Late</x-uio-later-button>')),
            );
            $this->assertSame(
                '<button name="{{ 2 + 2 }}">{{ 3 + 3 }}</button>',
                trim(Blade::render(
                    '<x-uio-form-button :name="$name">{{ $text }}</x-uio-form-button>',
                    [
                        'name' => '{{ 2 + 2 }}',
                        'text' => '{{ 3 + 3 }}',
                    ],
                )),
            );
        } finally {
            $files->deleteDirectory($directory);

            Facade::setFacadeApplication($previousFacade);

            $resolved->setValue(null, $previousResolved);

            Container::setInstance($previousContainer);
        }
    }
}

/**
 * Class BladeButton
 *
 * @category    Tests
 * @package     Xpressengine\Tests\UIObject
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class BladeButton extends AbstractUIObject
{
    public function render()
    {
        $required = isset($this->arguments['required']) ? ' required' : '';
        $disabled = ! empty($this->arguments['disabled']) ? ' disabled' : '';

        return '<button'.$required.$disabled.' name="'.e($this->arguments['name']).'">'.($this
            ->arguments['content'] ?? $this
            ->arguments['slot']).'</button>';
    }
}
