<?php

/**
 * Class RenderingAssetsTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Skins\Plugin\PluginSettingsSkin;
use DOMElement;
use DOMXPath;
use Illuminate\Routing\Route;
use Illuminate\Support\HtmlString;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use ReflectionMethod;
use Tests\Support\RenderingTestCase;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Html\Tags\CSSFile;
use Xpressengine\Presenter\Providers\PresenterInterceptServiceProvider;

/**
 * Class RenderingAssetsTest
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
final class RenderingAssetsTest extends RenderingTestCase
{
    public function test_plugin_assets_follow_ui_dependencies(): void
    {
        $frontend = $this->app[FrontendHandler::class];
        $skin = new class extends PluginSettingsSkin
        {
            protected function renderBlade($view = null)
            {
                return new HtmlString('<div>plugin screen</div>');
            }
        };

        $skin->setView('index')->render();
        $skin->setView('install-index')->render();

        $js = $frontend->output('js', 'body.append');

        foreach ([
            'plugin-index.js',
            'plugin-install.js',
        ] as $dependent) {
            $this->assertGreaterThan(strpos($js, 'xe-page.js'), strpos($js, $dependent));
            $this->assertGreaterThan(strpos($js, 'xe-form.js'), strpos($js, $dependent));
        }

        $frontend->css('assets/core/settings/css/admin.css')->load();

        $skin->setView('show')->render();

        $css = $frontend->output('css');

        $this->assertGreaterThan(
            strpos($css, 'admin.css'),
            strpos($css, 'idangerous.swiper.css'),
        );
    }

    public function test_category_and_toggle_keep_asset_order(): void
    {
        $routes = $this->routes;

        foreach ([
            'children',
            'store',
            'update',
            'destroy',
            'move',
        ] as $action) {
            $route = new Route('GET', 'categories/{id}/'.$action, static fn () => null);
            $routes->add($route->name('manage.category.edit.item.'.$action));
        }

        $routes->add((new Route(
            'POST',
            'toggle-menu',
            static fn () => null,
        ))->name('manage.toggleMenu.setting'));

        $frontend = $this->app[FrontendHandler::class];
        $frontend->css('/assets/core/settings/css/admin.css')->load();

        $this->app['view']->make(
            'category.index',
            [
                'categories' => [],
            ],
        )
            ->render();

        $css = $frontend->output('css');

        $this->assertGreaterThan(strpos($css, 'admin.css'), strpos($css, 'admin_menu.css'));

        CSSFile::init();

        $frontend->css('/assets/core/settings/css/admin.css')->load();

        $this->app['view']->make(
            'category.show',
            ['category' => (object) [
                'id' => 'test',
                'name' => 'Category',
            ]],
        )->render();

        $css = $frontend->output('css');

        $this->assertGreaterThan(strpos($css, 'admin.css'), strpos($css, 'admin_menu.css'));

        $frontend->css('https://maxcdn.bootstrapcdn.com/bootstrap/3.3.1/css/bootstrap.min.css')
            ->load();

        $frontend
            ->js('https://maxcdn.bootstrapcdn.com/bootstrap/3.2.0/js/bootstrap.min.js')
            ->appendTo('head')
            ->load();

        $this->app['view']->make(
            'toggleMenu.setting',
            [
                'typeIdable' => 'test',
                'type' => 'test',
                'instanceId' => null,
                'items' => [],
                'inherit' => false,
            ],
        )->render();

        $css = $frontend->output('css');
        $js = $frontend->output('js', 'head.append');

        $this->assertGreaterThan(
            strpos($css, 'bootstrap.min.css'),
            strpos($css, 'bootstrap-toggle.min.css'),
        );
        $this->assertGreaterThan(
            strpos($js, 'bootstrap.min.js'),
            strpos($js, 'bootstrap-toggle.min.js'),
        );
    }

    public function test_frontend_uses_the_resolved_page_language_over_a_previous_cookie(): void
    {
        $this->app['request']->cookies->set('locale', 'ko');
        $html = $this->app['view']->make('common.base', ['content' => ''])->render();

        self::assertStringContainsString('<html lang="en">', $html);
        self::assertStringContainsString("locale: 'en'", $html);
    }

    public function test_public_wrapper_preserves_theme_viewport(): void
    {
        $this->app[FrontendHandler::class]
            ->meta()
            ->name('viewport')
            ->content('width=720')
            ->load();

        $html = $this->app['view']->make('common.base', ['content' => ''])
            ->render();

        $viewports = (new DOMXPath($this->document($html)))->query('//head/meta[@name="viewport"]');

        $this->assertSame(1, $viewports->length);

        $viewport = $viewports->item(0);

        $this->assertInstanceOf(DOMElement::class, $viewport);
        $this->assertSame('width=720', $viewport->getAttribute('content'));
    }

    public function test_public_wrapper_keeps_custom_viewport(): void
    {
        $this->app[FrontendHandler::class]
            ->html('custom-viewport')
            ->content(
                "<meta content='width=640' name='viewport'>",
            )
            ->location('head.append')
            ->load();

        $html = $this->app['view']->make('common.base', ['content' => ''])
            ->render();

        $viewports = (new DOMXPath($this->document($html)))->query('//head/meta[@name="viewport"]');

        $this->assertSame(1, $viewports->length);

        $viewport = $viewports->item(0);

        $this->assertInstanceOf(DOMElement::class, $viewport);
        $this->assertSame('width=640', $viewport->getAttribute('content'));
    }

    public function test_settings_wrapper_omits_public_viewport(): void
    {
        $html = $this->app['view']->make(
            'common.base',
            [
                'content' => '',
                'isSettingsPage' => true,
            ],
        )->render();

        $this->assertSame(
            0,
            (new DOMXPath($this->document($html)))->query('//head/meta[@name="viewport"]')->length,
        );
    }

    public static function wrappers(): array
    {
        return [
            [
                'common.base',
            ],
            [
                'common.popup',
            ],
        ];
    }

    #[DataProvider('wrappers')]
    public function test_wrappers_render_aliases_and_css_slots(string $wrapper): void
    {
        $frontend = $this->app[FrontendHandler::class];

        foreach ([
            'head.prepend',
            'head.append',
            'body.prepend',
            'body.append',
        ] as $slot) {
            $frontend
                ->css('/'.$slot.'.css')
                ->location($slot)
                ->load();

            $frontend
                ->jsVariable(str_replace('.', '_', $slot), $slot)
                ->location($slot)
                ->load();
        }

        $frontend->title('Explicit A&B');

        $provider = new PresenterInterceptServiceProvider($this->app);
        (new ReflectionMethod($provider, 'loadTitle'))->invoke($provider, $frontend);

        $html = $this->app['view']->make($wrapper, ['content' => '<main>content</main>'])
            ->render();

        $document = $this->document($html);
        $xpath = new DOMXPath($document);

        $viewports = $xpath->query('//head/meta[@name="viewport"]');

        $this->assertSame($wrapper === 'common.base' ? 1 : 0, $viewports->length);

        if ($wrapper === 'common.base') {
            $viewport = $viewports->item(0);

            $this->assertInstanceOf(DOMElement::class, $viewport);
            $this->assertSame(
                'width=device-width, initial-scale=1',
                $viewport->getAttribute('content'),
            );
        }

        $this->assertSame(
            'Explicit A&B',
            trim($document->getElementsByTagName('title')->item(0)->textContent),
        );

        $this->assertSame(0, $xpath->query('//comment()')->length);
        $this->assertSame(2, $xpath->query('//head/link[@rel="stylesheet"]')->length);
        $this->assertSame(2, $xpath->query('//body/link[@rel="stylesheet"]')->length);

        foreach ([
            'head.prepend',
            'head.append',
            'body.prepend',
            'body.append',
        ] as $slot) {
            $this->assertSame(1, substr_count($html, '/'.$slot.'.css'));

            $element = str_starts_with($slot, 'head') ? 'head' : 'body';
            $key = str_replace('.', '_', $slot);

            $this->assertSame(
                1,
                $xpath->query("//{$element}/script[contains(text(), '{$key}')]")->length,
            );
        }

        $this->assertLessThan(strpos($html, '<main>'), strpos($html, '/body.prepend.css'));

        $this->assertGreaterThan(strpos($html, '</main>'), strpos($html, '/body.append.css'));
    }
}
