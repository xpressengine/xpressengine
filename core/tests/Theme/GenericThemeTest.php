<?php

namespace Xpressengine\Tests\Theme;

use Illuminate\Container\Container;
use Illuminate\Support\HtmlString;
use Mockery;
use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Presenter\Html\Tags\Html;
use Xpressengine\Theme\AbstractTheme;
use Xpressengine\Theme\GenericTheme;
use Xpressengine\Theme\ThemeHandler;

class GenericThemeTest extends TestCase
{
    public function testFooterHtmlDoesNotDependOnHeaderHtmlBeingConfigured(): void
    {
        $previous = Container::getInstance();
        $handlerProperty = new \ReflectionProperty(AbstractTheme::class, 'handler');
        $previousHandler = $handlerProperty->getValue();
        $state = [];
        foreach (['htmlList', 'sorted'] as $name) {
            $property = new \ReflectionProperty(Html::class, $name);
            $state[$name] = $property->getValue();
        }
        try {
            Html::init();
            $container = new Container;
            Container::setInstance($container);
            $container->instance('xe.translator', new class {
                public function get($id, $parameters = [], $locale = null) { return $id; }
            });
            $container->instance('xe.frontend', new class {
                public function html($name) { return new Html($name); }
            });
            $factory = Mockery::mock(\Illuminate\Contracts\View\Factory::class);
            $factory->shouldReceive('make')->andReturn(new HtmlString('<main>theme</main>'));
            $handler = Mockery::mock(ThemeHandler::class);
            $handler->shouldReceive('getViewFactory')->andReturn($factory);
            AbstractTheme::setHandler($handler);
            $theme = new class extends GenericTheme {
                public static function view($view) { return $view; }
                public static function info($key = null, $default = null) { return $default; }
            };
            $theme->setting(new ConfigEntity(['name' => 'theme', 'vars' => '{"_configFooterHtml":"<footer>footer only</footer>"}']));
            $this->assertSame('<main>theme</main>', (string) $theme->render());
            $this->assertStringContainsString('<footer>footer only</footer>', Html::output('body.append'));
            $this->assertSame('', Html::output('head.append'));
        } finally {
            $handlerProperty->setValue(null, $previousHandler);
            foreach ($state as $name => $value) {
                (new \ReflectionProperty(Html::class, $name))->setValue(null, $value);
            }
            Container::setInstance($previous);
            Mockery::close();
        }
    }
}
