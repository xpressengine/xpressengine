<?php

/**
 * Class GenericThemeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Theme;

use Illuminate\Container\Container;
use Illuminate\Contracts\View\Factory;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\HtmlString;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Html\Tags\Html;
use Xpressengine\Theme\Constructs\GenericTheme;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\Translation\Translator;

/**
 * Class GenericThemeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Theme
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class GenericThemeTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_footer_html_does_not_depend_on_header_html_being_configured(): void
    {
        $previous = Container::getInstance();
        $previousFacadeApplication = Facade::getFacadeApplication();
        $state = [];

        foreach ([
            'htmlList',
            'sorted',
        ] as $name) {
            $property = new ReflectionProperty(Html::class, $name);
            $state[$name] = $property->getValue();
        }

        try {
            Html::init();

            $container = new Container();
            Container::setInstance($container);
            Facade::setFacadeApplication($container);
            Facade::clearResolvedInstance(FrontendHandler::class);

            $container->instance(Translator::class, new class()
            {
                public function get($id, $parameters = [], $locale = null)
                {
                    return $id;
                }
            });
            $container->instance(FrontendHandler::class, new class()
            {
                public function html($name)
                {
                    return new Html($name);
                }
            });

            /** @var Factory&MockInterface $factory */
            $factory = Mockery::mock(Factory::class);
            $factory->shouldReceive('make')
                ->andReturn(new HtmlString('<main>theme</main>'));

            /** @var ThemeHandler&MockInterface $handler */
            $handler = Mockery::mock(ThemeHandler::class);
            $handler->shouldReceive('getViewFactory')->andReturn($factory);
            $container->instance(ThemeHandler::class, $handler);

            $theme = new class() extends GenericTheme
            {
                public static function view(string $view): string
                {
                    return $view;
                }

                public static function info($key = null, $default = null)
                {
                    return $default;
                }
            };
            $theme->setSetting(new ConfigEntity([
                'name' => 'theme',
                'vars' => '{"_configFooterHtml":"<footer>footer only</footer>"}',
            ]));

            $this->assertSame('<main>theme</main>', (string) $theme->render());
            $this->assertStringContainsString(
                '<footer>footer only</footer>',
                Html::output('body.append'),
            );
            $this->assertSame('', Html::output('head.append'));
        } finally {
            foreach ($state as $name => $value) {
                (new ReflectionProperty(Html::class, $name))->setValue(null, $value);
            }

            Facade::clearResolvedInstance(FrontendHandler::class);
            Facade::setFacadeApplication($previousFacadeApplication);
            Container::setInstance($previous);
        }
    }
}
