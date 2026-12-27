<?php

/**
 * Class PresenterRenderingTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Fixtures\ThemeRenderer;
use Tests\Support\RenderingTestCase;
use Xpressengine\Interception\Advisor\AdvisorRegistry;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Interception\Proxy\Loaders\EvalLoader;
use Xpressengine\Interception\Proxy\Pipes\ClassPipe;
use Xpressengine\Interception\Proxy\Pipes\MethodDefinitionPipe;
use Xpressengine\Interception\Proxy\ProxyGenerator;
use Xpressengine\Presenter\Exceptions\NotFoundFormatException;
use Xpressengine\Presenter\Html\HtmlPresenter;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Presenter\Providers\PresenterInterceptServiceProvider;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Seo\SeoHandler;
use Xpressengine\Settings\SettingsHandler;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Theme\Constructs\AbstractTheme;
use Xpressengine\Theme\ThemeEntity;
use Xpressengine\Theme\ThemeHandler;
use Xpressengine\Widget\WidgetParser;

/**
 * Class PresenterRenderingTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class PresenterRenderingTest extends RenderingTestCase
{
    public function test_keeps_generated_controller_title(): void
    {
        $generator = new ProxyGenerator(
            new EvalLoader,
            [
                new ClassPipe,
                new MethodDefinitionPipe,
            ],
        );

        $interception = new InterceptionHandler(
            new AdvisorRegistry,
            $generator,
        );

        $this->app->instance(InterceptionHandler::class, $interception);
        $this->app->instance(SiteHandler::class, new class
        {
            public function getSiteConfig()
            {
                return collect(['site_title' => 'Site Identity']);
            }
        });

        /** @var ThemeHandler&MockInterface $theme */
        $theme = Mockery::mock(ThemeHandler::class);
        $theme->shouldReceive('resolveAssignedTheme')
            ->once()
            ->andReturnNull();

        /** @var InstanceConfig&MockInterface $instance */
        $instance = Mockery::mock(InstanceConfig::class);
        $instance->shouldReceive('getInstanceId')->andReturn('test');

        $class = $interception->proxy(Presenter::class, 'Presenter');
        $presenter = new $class(
            $this->app['view'],
            $this->app['request'],
            $theme,
            Mockery::mock(SkinHandler::class),
            Mockery::mock(SettingsHandler::class),
            $instance,
        );

        $presenter->widgetParsing(false);

        /** @var SeoHandler&MockInterface $seo */
        $seo = Mockery::mock(SeoHandler::class);
        $seo->shouldReceive('import')->once();

        $this->app->instance(ExceptionHandler::class, Mockery::mock(ExceptionHandler::class));
        $parser = $this->app->make(WidgetParser::class);

        $presenter->register(
            'html',
            static fn ($presenter) => new HtmlPresenter(
                $presenter,
                $seo,
                $parser,
                ThemeRenderer::make($presenter->getThemeHandler()),
                'common.base',
                'common.popup',
            ),
        );

        $this->app->instance(Presenter::class, $presenter);
        (new PresenterInterceptServiceProvider($this->app))->boot();

        $namespace = 'RenderingPlugin'.bin2hex(random_bytes(6));
        $stub = file_get_contents(dirname(
            __DIR__,
            2,
        ).'/app/Console/Commands/Plugin/Scaffolds/stubs/plugin/src/Controller.stub');

        $stub = str_replace(
            [
                'DummyNamespace',
                'DummyPluginTitle',
                'DummyPluginName',
            ],
            [
                $namespace,
                'Generated A&B',
                $namespace,
            ],
            $stub,
        );

        $stub .= "\nclass Plugin { public static function asset(\$path) { return '/fixture/'.\$path; } }\n";

        file_put_contents($this->directory.'/Controller.php', $stub);

        mkdir($this->directory.'/views', 0755, true);

        file_put_contents(
            $this->directory.'/views/index.blade.php',
            '<main>{{ $title }}</main>',
        );

        $this->app['view']->addNamespace($namespace, $this->directory);
        require $this->directory.'/Controller.php';

        $controller = $namespace.'\\Controller';
        $html = (new $controller)->index()->render();
        $document = $this->document($html);

        $this->assertSame(
            'Generated A&B',
            trim($document->getElementsByTagName('title')->item(0)->textContent),
        );
        $this->assertSame(
            'Generated A&B',
            $document->getElementsByTagName('main')->item(0)->textContent,
        );
    }

    public function test_string_theme_responses_render_common_wrapper(): void
    {
        file_put_contents($this->directory.'/inner.blade.php', '<p>skin content</p>');

        $this->app['view']->getFinder()->prependLocation($this->directory);

        $theme = new ThemeEntity(
            new class extends AbstractTheme
            {
                public function render()
                {
                    return '<aside>policy-safe error</aside>';
                }
            },
        );

        /** @var ThemeHandler&MockInterface $themes */
        $themes = Mockery::mock(ThemeHandler::class);
        $themes->shouldReceive('getSelectedTheme')->andReturn($theme);
        $themes->shouldReceive('resolveAssignedTheme')
            ->once()
            ->andReturn($theme);

        /** @var InstanceConfig&MockInterface $instance */
        $instance = Mockery::mock(InstanceConfig::class);
        $instance->shouldReceive('getInstanceId')->andReturn('test');

        $presenter = new Presenter(
            $this->app['view'],
            $this->app['request'],
            $themes,
            Mockery::mock(SkinHandler::class),
            Mockery::mock(SettingsHandler::class),
            $instance,
        );

        $presenter->widgetParsing(false);

        /** @var SeoHandler&MockInterface $seo */
        $seo = Mockery::mock(SeoHandler::class);
        $seo->shouldReceive('import')->once();

        $this->app->instance(ExceptionHandler::class, Mockery::mock(ExceptionHandler::class));
        $parser = $this->app->make(WidgetParser::class);

        $presenter->register(
            'html',
            static fn ($presenter) => new HtmlPresenter(
                $presenter,
                $seo,
                $parser,
                ThemeRenderer::make($presenter->getThemeHandler()),
                'common.base',
                'common.popup',
            ),
        );

        $html = $presenter->make('inner')->render();

        $this->assertStringContainsString('<html', $html);
        $this->assertStringContainsString('<aside>policy-safe error</aside>', $html);
        $this->assertStringNotContainsString('skin content', $html);
    }

    public function test_unsupported_format_returns_406(): void
    {
        $request = Request::create(
            '/',
            'GET',
            [],
            [],
            [],
            ['HTTP_ACCEPT' => 'application/xml'],
        );

        $presenter = new Presenter(
            $this->app['view'],
            $request,
            Mockery::mock(ThemeHandler::class),
            Mockery::mock(SkinHandler::class),
            Mockery::mock(SettingsHandler::class),
            Mockery::mock(InstanceConfig::class),
        );

        try {
            $presenter->make('example');

            $this->fail('An unregistered format must not render as HTML.');
        } catch (NotFoundFormatException $exception) {
            $handler = new Handler($this->app);
            $response = $handler->render(
                Request::create(
                    '/',
                    'GET',
                    [],
                    [],
                    [],
                    ['HTTP_ACCEPT' => 'application/json'],
                ),
                $exception,
            );

            $this->assertSame(406, $response->getStatusCode());
        }
    }
}
