<?php

/**
 * Class SkinMethodResolverTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Skin;

use BadMethodCallException;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Support\Renderable;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use Xpressengine\Skin\Renderers\SkinMethodResolver;

/**
 * Class SkinMethodResolverTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinMethodResolverTest extends TestCase
{
    public function test_legacy_view_id_resolves_protected_renderer(): void
    {
        $resolver = new SkinMethodResolver();
        $skin = new TestResolverSkin();

        $render = $resolver->resolve(
            skin: $skin,
            view: 'board.list',
            except: [],
        );

        $this->assertNotNull($render);
        $this->assertSame('boardList', $render());
    }

    public function test_rejects_unsupported_view_identifier_characters(): void
    {
        $this->expectException(BadMethodCallException::class);
        $this->expectExceptionMessage('contains unsupported characters');

        (new SkinMethodResolver())->resolve(
            skin: new TestResolverSkin(),
            view: 'board<script>',
            except: [],
        );
    }

    public function test_pass_optional_view_argument(): void
    {
        $resolver = new SkinMethodResolver();
        $skin = new TestResolverSkin();

        $render = $resolver->resolve(
            skin: $skin,
            view: 'edit',
            except: [],
            withView: true,
        );

        $this->assertNotNull($render);
        $this->assertSame('edit', $render());
    }

    public function test_pass_required_view_argument(): void
    {
        $resolver = new SkinMethodResolver();

        $render = $resolver->resolve(
            skin: new TestRequiredViewResolverSkin(),
            view: 'edit',
            except: [],
            withView: true,
        );

        $this->assertNotNull($render);
        $this->assertSame('edit', $render());
    }

    public function test_rejects_view_argument_with_non_string_type(): void
    {
        $render = (new SkinMethodResolver())->resolve(
            skin: new TestNonStringViewResolverSkin(),
            view: 'edit',
            except: [],
            withView: true,
        );

        $this->assertNull($render);
    }

    public function test_union_keeps_view_and_lazy_renderable(): void
    {
        $skin = new class() implements Renderable, Htmlable
        {
            private string $view;

            protected function details(string|int $view): self
            {
                $this->view = $view;

                return $this;
            }

            public function render(): string
            {
                return $this->view;
            }

            public function toHtml(): string
            {
                return $this->render();
            }
        };

        $render = (new SkinMethodResolver())->resolve($skin, 'details', [], true);
        $result = $render();

        self::assertSame($skin, $result);
        self::assertSame('details', $result->render());
    }

    public function test_exposes_only_resolve_as_public_api(): void
    {
        $methods = array_map(
            static fn (ReflectionMethod $method): string => $method->getName(),
            (new ReflectionClass(SkinMethodResolver::class))->getMethods(
                ReflectionMethod::IS_PUBLIC,
            ),
        );

        $this->assertSame(['resolve'], $methods);
    }
}

/**
 * Class TestResolverSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TestResolverSkin
{
    protected function boardList(): string
    {
        return 'boardList';
    }

    protected function edit(string $view = 'default'): string
    {
        return $view;
    }
}

/**
 * Class TestRequiredViewResolverSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TestRequiredViewResolverSkin
{
    protected function edit(string $view): string
    {
        return $view;
    }
}

/**
 * Class TestNonStringViewResolverSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TestNonStringViewResolverSkin
{
    protected function edit(TestResolverSkin $view): string
    {
        return $view::class;
    }
}
