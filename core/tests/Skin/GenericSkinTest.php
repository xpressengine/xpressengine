<?php

namespace Xpressengine\Tests\Skin;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\HtmlString;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xpressengine\Skin\AbstractSkin;
use Xpressengine\Skin\Events\SkinRenderingAfter;
use Xpressengine\Skin\Events\SkinRenderingBefore;
use Xpressengine\Skin\GenericSkin;

class GenericSkinTest extends TestCase
{
    public static function unsafeFiles(): array
    {
        return [['php://filter/resource=secret.php'], ['../secret.php'], ['templates/../secret.php'], ["bad\0.php"], ['secret.txt']];
    }

    #[DataProvider('unsafeFiles')]
    public function testRejectsUnsafeTemplatePaths(string $path): void
    {
        $skin = new class extends GenericSkin {};
        $this->expectException(\InvalidArgumentException::class);
        $skin->setFile($path);
    }

    public function testExplicitPhpFileOverridesPreviousViewAndKeepsAbsolutePathContract(): void
    {
        $previous = Container::getInstance();
        try {
            $container = new Container;
            Container::setInstance($container);
            $factory = Mockery::mock(\Illuminate\Contracts\View\Factory::class);
            $factory->shouldReceive('file')->with('/trusted/forms/register.blade.php', [], Mockery::type('array'))
                ->once()->andReturn(new HtmlString('<form>register</form>'));
            $container->instance('view', $factory);
            $container->instance(\Illuminate\Contracts\View\Factory::class, $factory);
            $skin = new class extends GenericSkin {};
            $this->assertSame('<form>register</form>', (string) $skin->setView('missing')->setFile('/trusted/forms/register.blade.php')->render());
        } finally {
            Container::setInstance($previous);
            Mockery::close();
        }
    }

    public function testCustomSkinMethodsKeepViewArgumentsAndResolveServiceDependencies(): void
    {
        $previous = Container::getInstance();
        try {
            $container = new Container;
            $events = new Dispatcher($container);
            $container->instance('events', $events);
            Container::setInstance($container);
            $seen = [];
            $events->listen(SkinRenderingBefore::class, function ($event) use (&$seen) { $seen[] = $event::class; });
            $events->listen(SkinRenderingAfter::class, function ($event) use (&$seen) { $seen[] = $event::class; });
            $skin = new class extends GenericSkin {
                protected function customView($legacyName, \stdClass $service)
                {
                    return $legacyName.':'.$service->title;
                }
            };
            $container->instance(\stdClass::class, (object) ['title' => 'injected']);
            $this->assertSame('custom-view:injected', $skin->setView('custom-view')->render());
            $this->assertSame([SkinRenderingBefore::class, SkinRenderingAfter::class], $seen);
        } finally {
            Container::setInstance($previous);
        }
    }

    public function testFrameworkMutatorsCannotBeDispatchedAsSkinViews(): void
    {
        $skin = new class(['secret']) extends AbstractSkin {};
        $this->expectException(\BadMethodCallException::class);
        $skin->setView('setting')->render();
    }
}
