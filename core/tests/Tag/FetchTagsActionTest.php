<?php

/**
 * Class FetchTagsActionTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Tag;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Tag\Actions\FetchTagsAction;
use Xpressengine\Tag\Models\Tag;

/**
 * Class FetchTagsActionTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class FetchTagsActionTest extends TestCase
{
    public function test_tag_collection_preserves_eloquent_collection_contract(): void
    {
        $tag = new Tag();
        $otherModel = new class() extends Model
        {
        };

        $action = new FetchTagsAction();

        $tagCollectionMethod = new ReflectionMethod(FetchTagsAction::class, 'tagCollection');

        /** @var EloquentCollection<int, Tag> $result */
        $result = $tagCollectionMethod->invoke(
            $action,
            new EloquentCollection([$tag, $otherModel]),
        );

        self::assertInstanceOf(EloquentCollection::class, $result);
        self::assertCount(1, $result);
        self::assertSame($tag, $result->first());
    }

    public function test_like_prefix_escapes_wildcards_and_escape_char(): void
    {
        $action = new FetchTagsAction();

        $escapeLikePrefixMethod = new ReflectionMethod(
            FetchTagsAction::class,
            'escapeLikePrefix',
        );

        $result = $escapeLikePrefixMethod->invoke(
            $action,
            'a%b_c\\d',
        );

        self::assertSame('a\\%b\\_c\\\\d', $result);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}
