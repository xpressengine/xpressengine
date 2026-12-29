<?php

/**
 * Class CommonTagContractTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Frontend;

use App\Facades\XeLang;
use DOMDocument;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Html\Tags\CSSFile;
use Xpressengine\Presenter\Html\Tags\JSFile;
use Xpressengine\Presenter\Html\Tags\JSVariable;
use Xpressengine\Presenter\Html\Tags\Meta;
use Xpressengine\Presenter\Html\Tags\Preload;
use Xpressengine\Presenter\Html\Tags\Route;
use Xpressengine\Presenter\Html\Tags\Translation;
use Xpressengine\Translation\Translator;

/**
 * Class CommonTagContractTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CommonTagContractTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private array $previousState = [];

    public function test_attribute_escaping_preserves_browser_values(): void
    {
        $css = new CSSFile('/style.css?next="unsafe"&a=1');
        $js = new JSFile('/script.js?next="unsafe"&a=1');

        Preload::init();
        Meta::init();

        $js
            ->module()
            ->nonce('n" onload="unsafe')
            ->integrity('sha256-example')
            ->crossorigin();

        $css
            ->nonce('n" onload="unsafe')
            ->integrity('sha256-example')
            ->crossorigin();

        (new Preload)
            ->href('/font.woff?a=1&b=2')
            ->nonce('n" onload="unsafe')
            ->integrity('sha256-font')
            ->load();

        (new Meta)
            ->name('description')
            ->content('A&B "quoted" <unsafe>')
            ->load();

        $document = new DOMDocument;
        $document->loadHTML(
            $css->render('/style.css?next="unsafe"&a=1').$js
                ->render('/script.js?next="unsafe"&a=1').Preload::output().Meta::output(),
        );

        $script = $document->getElementsByTagName('script')->item(0);

        $this->assertSame('module', $script->getAttribute('type'));
        $this->assertSame('/script.js?next="unsafe"&a=1', $script->getAttribute('src'));
        $this->assertSame('n" onload="unsafe', $script->getAttribute('nonce'));
        $this->assertFalse($script->hasAttribute('onload'));
        $this->assertSame('sha256-example', $script->getAttribute('integrity'));
        $this->assertSame('anonymous', $script->getAttribute('crossorigin'));

        $link = $document->getElementsByTagName('link')->item(0);

        $this->assertSame('/style.css?next="unsafe"&a=1', $link->getAttribute('href'));
        $this->assertFalse($link->hasAttribute('onload'));
        $this->assertSame(
            'sha256-font',
            $document->getElementsByTagName('link')->item(1)->getAttribute('integrity'),
        );
        $this->assertSame(
            'A&B "quoted" <unsafe>',
            $document->getElementsByTagName('meta')->item(0)->getAttribute('content'),
        );
    }

    public function test_reregisters_unloaded_meta_alias(): void
    {
        Meta::init();

        $old = (new Meta('description'))
            ->name('description')
            ->content('old')
            ->load();

        $old->unload();

        (new Meta('description'))
            ->name('description')
            ->content('replacement')
            ->load();

        $this->assertStringContainsString('replacement', Meta::output());
        $this->assertStringNotContainsString('old', Meta::output());
    }

    public function test_dynamic_registration_resets_request_state(): void
    {
        (new Route(
            'stale',
            [
                'uri' => 'old',
                'methods' => [
                    'GET',
                ],
                'params' => [],
            ],
        ));

        $frontend = new FrontendHandler;
        $frontend->addTag('route', Route::class);

        $this->assertSame([], Route::getRoutes());

        $frontend->route(
            'current',
            [
                'uri' => 'new',
                'methods' => [
                    'POST',
                ],
                'params' => [],
            ],
        );

        $this->assertSame('current', Route::getRoutes()['current']['name']);

        $frontend->addTag('route', Route::class);

        $this->assertSame([], Route::getRoutes());
    }

    public function test_route_json_keeps_name_and_blocks_breakout(): void
    {
        Route::init();

        $name = '</script><script>unsafe</script>';
        new Route(
            $name,
            [
                'uri' => 'posts/{id}',
                'methods' => [
                    'GET',
                ],
                'params' => [
                    'id' => 'A&B "quoted"',
                ],
            ],
        );

        $json = Route::output();

        $this->assertStringNotContainsString('<', $json);

        $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame($name, $payload[$name]['name']);
        $this->assertSame('A&B "quoted"', $payload[$name]['params']['id']);

        Route::init();

        $this->assertSame([], Route::getRoutes());
    }

    public function test_translation_resets_keys_and_escapes_data(): void
    {
        $previous = Container::getInstance();
        $previousFacade = Facade::getFacadeApplication();
        $resolved = new ReflectionProperty(Facade::class, 'resolvedInstance');
        $previousResolved = $resolved->getValue();
        $property = new ReflectionProperty(Translation::class, 'keys');
        $previousKeys = $property->getValue();

        try {
            $app = new Container;
            Container::setInstance($app);
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($app);

            if (! class_exists('XeLang')) {
                class_alias(XeLang::class, 'XeLang');
            }

            $translator = Mockery::mock();
            $translator->shouldReceive('getLocales')->andReturn(['en']);
            $translator->shouldReceive('getFallbackLocale')->andReturn('en');
            $translator->shouldReceive('getLocaleText')
                ->with('en')
                ->andReturn('English');
            $translator->shouldReceive('getOriginalLine')
                ->with('test::current')
                ->andReturn('</script><script>unsafe</script>');
            $app->instance(Translator::class, $translator);

            Translation::init();

            new Translation('test::previous');

            Translation::init();

            new Translation('test::current');

            $json = Translation::output();

            $this->assertStringNotContainsString('<', $json);
            $this->assertSame(
                ['test::current' => '</script><script>unsafe</script>'],
                json_decode(
                    $json,
                    true,
                    512,
                    JSON_THROW_ON_ERROR,
                )['terms'],
            );
            $this->assertSame(
                ['test::current' => '</script><script>unsafe</script>'],
                Translation::getTransList(),
            );
        } finally {
            $property->setValue(null, $previousKeys);

            Facade::setFacadeApplication($previousFacade);

            $resolved->setValue(null, $previousResolved);

            Container::setInstance($previous);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            Meta::class => [
                'tags',
                'unloaded',
                'aliasSeq',
            ],
            Preload::class => [
                'tags',
            ],
            Route::class => [
                'routes',
            ],
            JSVariable::class => [
                'variables',
            ],
        ] as $class => $properties) {
            foreach ($properties as $name) {
                $property = new ReflectionProperty($class, $name);

                $this->previousState[] = [
                    $property,
                    $property->getValue(),
                ];
            }
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->previousState as [$property, $value]) {
            $property->setValue(null, $value);
        }

        parent::tearDown();
    }
}
