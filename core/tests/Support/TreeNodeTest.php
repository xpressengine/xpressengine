<?php

/**
 * Class TreeNodeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Support;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xpressengine\Support\Tree\Node;
use Xpressengine\Support\Tree\NodeInterface;

/**
 * Class TreeNodeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TreeNodeTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    #[DataProvider('parentBreadcrumbKinds')]
    public function test_breadcrumbs_keep_keys_order_and_collection(string $kind): void
    {
        $ancestor = Mockery::mock(Node::class)->makePartial();
        $ancestor->setRawAttributes(['id' => 1], true);
        $items = ['root' => $ancestor];
        $breadcrumbs = match ($kind) {
            'array' => $items,
            'eloquent' => new EloquentCollection($items),
            'support' => new Collection($items),
        };

        /** @var NodeInterface&MockInterface $parent */
        $parent = Mockery::mock(NodeInterface::class);
        $parent->shouldReceive('getBreadcrumbs')
            ->once()
            ->andReturn($breadcrumbs);

        $node = Mockery::mock(Node::class)->makePartial();
        $node->setRawAttributes(['id' => 2], true);
        $node->setParent($parent);

        $actual = $node->getBreadcrumbs();

        if ($breadcrumbs instanceof Collection) {
            $this->assertSame($breadcrumbs, $actual);
        } else {
            $this->assertInstanceOf(EloquentCollection::class, $actual);
        }

        $this->assertSame(
            [
                'root' => $ancestor,
                0 => $node,
            ],
            $actual->all(),
        );

        if ($actual instanceof EloquentCollection) {
            $this->assertSame(
                [
                    'root' => 1,
                    0 => 2,
                ],
                $actual->modelKeys(),
            );
        }
    }

    public static function parentBreadcrumbKinds(): array
    {
        return [
            'array' => [
                'array',
            ],
            'eloquent' => [
                'eloquent',
            ],
            'support' => [
                'support',
            ],
        ];
    }
}
