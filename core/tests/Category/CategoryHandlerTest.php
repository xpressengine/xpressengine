<?php

/**
 * Class CategoryHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Category;

use Exception;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Throwable;
use UnexpectedValueException;
use Xpressengine\Category\CategoryHandler;
use Xpressengine\Category\Repositories\CategoryItemRepository;
use Xpressengine\Category\Repositories\CategoryRepository;

/**
 * Class CategoryHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CategoryHandlerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_delete_cate(): void
    {
        list($cateRepo, $itemRepo) = $this->getMocks();

        /** @var CategoryHandler&MockInterface $instance */
        $instance = m::mock(
            CategoryHandler::class,
            [
                $cateRepo,
                $itemRepo,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()->makePartial();

        $mockItem1 = m::mock('Xpressengine\Category\Models\CategoryItem');
        $mockItem2 = m::mock('Xpressengine\Category\Models\CategoryItem');
        $mockModel = m::mock('Xpressengine\Category\Models\Category');

        $mockModel->shouldReceive('getProgenitors')->andReturn([
            $mockItem1,
            $mockItem2,
        ]);

        $cateRepo->shouldReceive('delete')
            ->once()
            ->with($mockModel)
            ->andReturn(true);

        $instance->shouldReceive('deleteItem')
            ->once()
            ->with($mockItem1)
            ->andReturnNull();
        $instance->shouldReceive('deleteItem')
            ->once()
            ->with($mockItem2)
            ->andReturnNull();

        $result = $instance->deleteCate($mockModel);

        $this->assertTrue($result);
    }

    public function test_reuses_parents_but_scopes_children_by_parent(): void
    {
        /** @var CategoryHandler&MockInterface $handler */
        $handler = m::mock(CategoryHandler::class, $this->getMocks());
        $handler->makePartial();

        $category = m::mock('Xpressengine\Category\Models\Category');

        $handler->shouldReceive('createItem')
            ->times(5)
            ->with(
                $category,
                m::type('array'),
            )
            ->andReturnUsing(
                static function ($_category, $attributes) {
                    static $id = 0;

                    $attributes['id'] = ++$id;

                    return (object) $attributes;
                },
            );

        $first = [
            'A',
            'News',
        ];

        $sibling = [
            'A',
            'Events',
        ];

        $other = [
            'B',
            'News',
        ];

        $items = $handler->createItemsByHierarchies(
            $category,
            [
                $first,
                $sibling,
                $other,
                $first,
            ],
        );

        $this->assertNull($items->get('A')->parent_id);
        $this->assertSame($items->get('A')->id, $items->get('A.News')->parent_id);
        $this->assertSame($items->get('A')->id, $items->get('A.Events')->parent_id);
        $this->assertSame($items->get('B')->id, $items->get('B.News')->parent_id);
        $this->assertNotSame($items->get('A.News')->id, $items->get('B.News')->id);
    }

    public function test_update_item(): void
    {
        list($cateRepo, $itemRepo) = $this->getMocks();

        $instance = new CategoryHandler($cateRepo, $itemRepo);

        $mockItem = m::mock('Xpressengine\Category\Models\CategoryItem');
        $mockItem->shouldReceive('getParentIdName')->andReturn('parentId');
        $mockItem->shouldReceive('getOriginal')
            ->with('parentId')
            ->andReturn(1);

        $itemRepo->shouldReceive('update')
            ->once()
            ->with(
                $mockItem,
                [
                    'word' => 'test',
                    'parentId' => 1,
                ],
            )
            ->andReturn($mockItem);

        $item = $instance->updateItem($mockItem, ['word' => 'test']);

        $this->assertInstanceOf('Xpressengine\Category\Models\CategoryItem', $item);
    }

    public function test_force_delete_item_removes_descendants(): void
    {
        list($cateRepo, $itemRepo) = $this->getMocks();

        /** @var CategoryHandler&MockInterface $instance */
        $instance = m::mock(
            CategoryHandler::class,
            [
                $cateRepo,
                $itemRepo,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()->makePartial();

        $mockItem = m::mock('Xpressengine\Category\Models\CategoryItem');
        $mockDesc1 = m::mock('Xpressengine\Category\Models\CategoryItem');

        $mockItem->shouldReceive('hasMacro')->andReturn(false);
        $mockItem->shouldReceive('getAttribute')
            ->with('descendants')
            ->andReturn([$mockDesc1]);

        $itemRepo->shouldReceive('delete')
            ->once()
            ->with($mockDesc1);
        $itemRepo->shouldReceive('delete')
            ->once()
            ->with($mockItem)
            ->andReturn(true);

        $result = $instance->deleteItem($mockItem, true);

        $this->assertTrue($result);
    }

    public function test_delete_item_reparents_descendants(): void
    {
        list($cateRepo, $itemRepo) = $this->getMocks();

        /** @var CategoryHandler&MockInterface $instance */
        $instance = m::mock(
            CategoryHandler::class,
            [
                $cateRepo,
                $itemRepo,
            ],
        );

        $instance->shouldAllowMockingProtectedMethods()->makePartial();

        $mockItem = m::mock('Xpressengine\Category\Models\CategoryItem');
        $mockDesc1 = m::mock('Xpressengine\Category\Models\CategoryItem');

        $mockItem->shouldReceive('hasMacro')->andReturn(false);
        $mockItem->shouldReceive('getAttribute')
            ->with('descendants')
            ->andReturn([$mockDesc1]);

        $mockItem->shouldReceive('getDepth')
            ->withNoArgs()
            ->andReturn(0);

        $mockDesc1->shouldReceive('getDepth')
            ->withNoArgs()
            ->andReturn(1);

        $itemRepo->shouldReceive('setNewParent')
            ->once()
            ->with($mockDesc1, $mockItem);
        $itemRepo->shouldReceive('decrementDepth')
            ->once()
            ->with($mockDesc1, $mockItem);

        $itemRepo->shouldReceive('delete')
            ->once()
            ->with($mockItem)
            ->andReturn(true);

        $result = $instance->deleteItem($mockItem, false);

        $this->assertTrue($result);
    }

    public function test_move_rejects_a_non_model_parent_before_saving(): void
    {
        [$categories, $items] = $this->getMocks();
        $item = m::mock(\Xpressengine\Category\Models\CategoryItem::class);
        $item->shouldReceive('getParent')->andReturn(m::mock(\Xpressengine\Support\Tree\NodeInterface::class));
        $item->shouldNotReceive('save');

        $this->expectException(UnexpectedValueException::class);
        (new CategoryHandler($categories, $items))->moveTo($item);
    }

    public function test_move_to_rejects_self_parent(): void
    {
        list($cateRepo, $itemRepo) = $this->getMocks();

        $instance = new CategoryHandler($cateRepo, $itemRepo);

        $mockItem = m::mock('Xpressengine\Category\Models\CategoryItem');
        $mockItem->shouldReceive('getKey')->andReturn(1);

        $mockParent = m::mock('Xpressengine\Category\Models\CategoryItem');
        $mockParent->shouldReceive('getKey')->andReturn(1);

        $mockItem->shouldReceive('getParent')->andReturnNull();

        try {
            $instance->moveTo($mockItem, $mockParent);

            $this->assertTrue(false);
        } catch (Exception $e) {
            $this->assertInstanceOf(
                'Xpressengine\Category\Exceptions\UnableMoveToSelfException',
                $e,
            );
        }
    }

    public function test_move_to(): void
    {
        list($cateRepo, $itemRepo) = $this->getMocks();

        $instance = $this->getMockBuilder(CategoryHandler::class)
            ->setConstructorArgs([
                $cateRepo,
                $itemRepo,
            ])
            ->onlyMethods([
                'linkHierarchy',
                'unlinkHierarchy',
            ])
            ->getMock();

        $mockItem = m::mock('Xpressengine\Category\Models\CategoryItem');
        $mockItem->shouldReceive('getParentIdName')->andReturn('parentId');
        $mockItem->shouldReceive('getKey')->andReturn(1);
        $mockItem->shouldReceive('setAttribute');
        $mockItem->shouldReceive('save')->andReturnNull();

        $mockParent = m::mock('Xpressengine\Category\Models\CategoryItem');
        $mockParent->shouldReceive('getKey')->andReturn(2);

        $mockOldParent = m::mock('Xpressengine\Category\Models\CategoryItem');
        $mockOldParent->shouldReceive('getKey')->andReturn(3);

        $mockItem->shouldReceive('getParent')->andReturn($mockOldParent);

        $instance->expects($this->once())
            ->method('unlinkHierarchy')
            ->with($mockItem, $mockOldParent);

        $instance->expects($this->once())
            ->method('linkHierarchy')
            ->with($mockItem, $mockParent);

        $mockItem->shouldReceive('newQuery')->andReturnSelf();

        $itemRepo->shouldReceive('find')
            ->once()
            ->with(1)
            ->andReturn($mockItem);

        $instance->moveTo($mockItem, $mockParent);
    }

    /**
     * @return array{
     *     CategoryRepository&MockInterface,
     *     CategoryItemRepository&MockInterface
     * }
     *
     * @throws Throwable
     */
    protected function getMocks(): array
    {
        return [
            m::mock('Xpressengine\Category\Repositories\CategoryRepository'),
            m::mock('Xpressengine\Category\Repositories\CategoryItemRepository'),
        ];
    }
}
