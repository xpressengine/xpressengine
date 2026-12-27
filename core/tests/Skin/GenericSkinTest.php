<?php

/**
 * Class GenericSkinTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Skin;

use BadMethodCallException;
use Illuminate\Container\Container;
use Illuminate\Contracts\View\Factory;
use Illuminate\Events\Dispatcher;
use InvalidArgumentException;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Xpressengine\Skin\Constructs\AbstractSkin;
use Xpressengine\Skin\Constructs\GenericSkin;
use Xpressengine\Skin\Events\SkinRenderingAfter;
use Xpressengine\Skin\Events\SkinRenderingBefore;
use Xpressengine\Skin\Renderers\SkinMethodResolver;

/**
 * Class GenericSkinTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class GenericSkinTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public static function unsafeFiles(): array
    {
        return [
            [
                'php://filter/resource=secret.php',
            ],
            [
                '/trusted/forms/register.blade.php',
            ],
            [
                'C:\\templates\\register.php',
            ],
            [
                '\\\\server\\share\\register.php',
            ],
            [
                '../secret.php',
            ],
            [
                'templates/../secret.php',
            ],
            [
                "bad\0.php",
            ],
            [
                'secret.txt',
            ],
        ];
    }

    #[DataProvider('unsafeFiles')]
    public function test_rejects_unsafe_template_paths(string $path): void
    {
        $skin = new class extends GenericSkin
        {
        };

        $this->expectException(InvalidArgumentException::class);

        $skin->setFile($path);
    }

    public function test_relative_php_file_overrides_view(): void
    {
        $previous = Container::getInstance();

        try {
            $container = new Container;
            Container::setInstance($container);

            /** @var Factory&MockInterface $factory */
            $factory = Mockery::mock(Factory::class);
            $factory->shouldReceive('file')
                ->with(
                    'forms/register.blade.php',
                    [],
                    Mockery::type('array'),
                )
                ->once()
                ->andReturn('<form>register</form>');
            $container->instance('view', $factory);
            $container->instance(Factory::class, $factory);

            $skin = new class extends GenericSkin
            {
            };

            $this->assertSame(
                '<form>register</form>',
                (string) $skin
                    ->setView('missing')
                    ->setFile('forms/register.blade.php')
                    ->render(),
            );
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_injects_view_and_custom_method_dependencies(): void
    {
        $previous = Container::getInstance();

        try {
            $container = new Container;
            $events = new Dispatcher($container);
            $container->instance('events', $events);
            Container::setInstance($container);

            $seen = [];
            $events->listen(SkinRenderingBefore::class, function ($event) use (&$seen) {
                $seen[] = $event::class;
            });

            $events->listen(SkinRenderingAfter::class, function ($event) use (&$seen) {
                $seen[] = $event::class;
            });

            $skin = new class extends GenericSkin
            {
                protected function customView($legacyName, stdClass $service)
                {
                    return $legacyName.':'.$service->title;
                }
            };

            $container->instance(stdClass::class, (object) ['title' => 'injected']);

            $this->assertSame(
                'custom-view:injected',
                $skin
                    ->setView('custom-view')
                    ->render(),
            );

            $this->assertSame(
                [
                    SkinRenderingBefore::class,
                    SkinRenderingAfter::class,
                ],
                $seen,
            );
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_binds_named_view_and_rejects_bad_arguments(): void
    {
        $skin = new class extends GenericSkin
        {
            protected function details(
                stdClass $service,
                string $view,
                string $suffix = '!',
            ): string {
                return $view.$suffix;
            }

            protected function page(int $view): string
            {
                return (string) $view;
            }
        };

        $this->assertSame('details!', $skin->setView('details')->render());
        $this->assertNull((new SkinMethodResolver)->resolve($skin, 'page', [], true));
    }

    public function test_blocks_mutators_as_views(): void
    {
        $skin = new class(['secret']) extends AbstractSkin
        {
        };

        $this->expectException(BadMethodCallException::class);

        $skin->setView('setting')->render();
    }
}
