<?php

/**
 * Class TagHandlerTest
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
use Illuminate\Support\Collection as BaseCollection;
use PHPUnit\Framework\TestCase;
use Xpressengine\Tag\Actions\FetchTaggablesAction;
use Xpressengine\Tag\Actions\FetchTagsAction;
use Xpressengine\Tag\Actions\ManageTagAction;
use Xpressengine\Tag\Actions\SyncTaggablesAction;
use Xpressengine\Tag\Decomposers\Contracts\Decomposer;
use Xpressengine\Tag\Support\TagWordNormalizer;
use Xpressengine\Tag\TagHandler;

/**
 * Class TagHandlerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TagHandlerTest extends TestCase
{
    public function test_set_delegates_to_action(): void
    {
        $expected = new EloquentCollection([new \Xpressengine\Tag\Models\Tag()]);

        [
            $action,
            $fetchTagsAction,
            $fetchTaggablesAction,
            $syncTaggablesAction,
            $decomposer,
            $normalizer,
        ] = $this->getDoubles(
            manageTagAction: new TagHandlerTestManageTagAction($expected),
        );

        $handler = new TagHandler(
            $action,
            $fetchTagsAction,
            $fetchTaggablesAction,
            $syncTaggablesAction,
            $decomposer,
            $normalizer,
        );

        self::assertSame($expected, $handler->set('taggable-id', ['laravel']));
    }

    public function test_similar_delegates_to_store_with_decomposed_word(): void
    {
        $expected = new EloquentCollection([new \Xpressengine\Tag\Models\Tag()]);

        [
            $action,
            $fetchTagsAction,
            $fetchTaggablesAction,
            $syncTaggablesAction,
            $decomposer,
            $normalizer,
        ] = $this->getDoubles(
            fetchTagsAction: new TagHandlerTestFetchTagsAction($expected),
            decomposer: new class() implements Decomposer
            {
                public function execute(string $string): string
                {
                    TestCase::assertSame('가', $string);

                    return 'ㄱㅏ';
                }
            },
        );

        $handler = new TagHandler(
            $action,
            $fetchTagsAction,
            $fetchTaggablesAction,
            $syncTaggablesAction,
            $decomposer,
            $normalizer,
        );

        self::assertSame($expected, $handler->similar('가', 10, 'board'));
    }

    public function test_fetch_by_tag_delegates_to_fetch_taggables_action(): void
    {
        $expected = new BaseCollection([(object) ['taggable_id' => 'board-1']]);

        [
            $action,
            $fetchTagsAction,
            $fetchTaggablesAction,
            $syncTaggablesAction,
            $decomposer,
            $normalizer,
        ] = $this->getDoubles(
            fetchTaggablesAction: new TagHandlerTestFetchTaggablesAction($expected),
        );

        $handler = new TagHandler(
            $action,
            $fetchTagsAction,
            $fetchTaggablesAction,
            $syncTaggablesAction,
            $decomposer,
            $normalizer,
        );

        self::assertSame($expected, $handler->fetchByTag(7));
    }

    public function test_detach_delegates_to_sync_taggables_action(): void
    {
        $tags = [new \Xpressengine\Tag\Models\Tag()];

        [
            $action,
            $fetchTagsAction,
            $fetchTaggablesAction,
            $syncTaggablesAction,
            $decomposer,
            $normalizer,
        ] = $this->getDoubles(
            syncTaggablesAction: new TagHandlerTestSyncTaggablesAction($tags),
        );

        $handler = new TagHandler(
            $action,
            $fetchTagsAction,
            $fetchTaggablesAction,
            $syncTaggablesAction,
            $decomposer,
            $normalizer,
        );
        $handler->detach('board-1', $tags);
    }

    /**
     * @return array{
     *     0: ManageTagAction,
     *     1: FetchTagsAction,
     *     2: FetchTaggablesAction,
     *     3: SyncTaggablesAction,
     *     4: Decomposer,
     *     5: TagWordNormalizer
     * }
     */
    private function getDoubles(
        ?ManageTagAction $manageTagAction = null,
        ?FetchTagsAction $fetchTagsAction = null,
        ?FetchTaggablesAction $fetchTaggablesAction = null,
        ?SyncTaggablesAction $syncTaggablesAction = null,
        ?Decomposer $decomposer = null,
    ): array {
        return [
            $manageTagAction ?? new TagHandlerTestManageTagAction(),
            $fetchTagsAction ?? new TagHandlerTestFetchTagsAction(),
            $fetchTaggablesAction ?? new TagHandlerTestFetchTaggablesAction(),
            $syncTaggablesAction ?? new TagHandlerTestSyncTaggablesAction(),
            $decomposer ?? new class() implements Decomposer
            {
                public function execute(string $string): string
                {
                    return $string;
                }
            },
            new TagWordNormalizer(),
        ];
    }
}
/**
 * Class TagHandlerTestManageTagAction
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class TagHandlerTestManageTagAction extends ManageTagAction
{
    public function __construct(private ?EloquentCollection $expected = null)
    {
    }

    public function set(
        string|int $taggableId,
        array $normalizedWords = [],
        ?string $instanceId = null,
    ): EloquentCollection {
        TestCase::assertSame('taggable-id', $taggableId);
        TestCase::assertSame(['laravel'], $normalizedWords);
        TestCase::assertNull($instanceId);

        return $this->expected ?? new EloquentCollection();
    }
}

/**
 * Class TagHandlerTestFetchTagsAction
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class TagHandlerTestFetchTagsAction extends FetchTagsAction
{
    public function __construct(private ?EloquentCollection $expected = null)
    {
    }

    public function fetchSimilar(
        string $decomposed,
        int $take = 15,
        ?string $instanceId = null,
    ): EloquentCollection {
        TestCase::assertSame('ㄱㅏ', $decomposed);
        TestCase::assertSame(10, $take);
        TestCase::assertSame('board', $instanceId);

        return $this->expected ?? new EloquentCollection();
    }
}

/**
 * Class TagHandlerTestFetchTaggablesAction
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class TagHandlerTestFetchTaggablesAction extends FetchTaggablesAction
{
    public function __construct(private ?BaseCollection $expected = null)
    {
    }

    public function byTag(string|int $tagId): BaseCollection
    {
        TestCase::assertSame(7, $tagId);

        return $this->expected ?? new BaseCollection();
    }
}

/**
 * Class TagHandlerTestSyncTaggablesAction
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class TagHandlerTestSyncTaggablesAction extends SyncTaggablesAction
{
    public function __construct(private array $expectedTags = [])
    {
    }

    public function detach(string|int $taggableId, iterable $tags): void
    {
        TestCase::assertSame('board-1', $taggableId);
        TestCase::assertSame($this->expectedTags, $tags);
    }
}
