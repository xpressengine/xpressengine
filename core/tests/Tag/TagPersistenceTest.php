<?php

/**
 * Class TagPersistenceTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Tag;

use App\Facades\XeSite;
use Illuminate\Container\Container;
use Illuminate\Database\QueryException;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Facades\Facade;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PDO;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Database\VirtualConnection;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Tag\Actions\FetchTaggablesAction;
use Xpressengine\Tag\Actions\FetchTagsAction;
use Xpressengine\Tag\Actions\ManageTagAction;
use Xpressengine\Tag\Actions\SyncTaggablesAction;
use Xpressengine\Tag\Decomposers\SimpleDecomposer;
use Xpressengine\Tag\Exceptions\TagException;
use Xpressengine\Tag\Models\Builders\TagBuilder;
use Xpressengine\Tag\Support\TagWordNormalizer;
use Xpressengine\Tag\Tag;
use Xpressengine\Tag\TagHandler;

/**
 * Class TagPersistenceTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RequiresPhpExtension('pdo_sqlite')]
final class TagPersistenceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private SQLiteConnection $database;

    private FetchTagsAction $fetch;

    private TagHandler $handler;

    private $previousContainer;

    private $previousFacadeApplication;

    public function test_clear_preserves_other_links_and_counts(): void
    {
        $this->database->table('tags')->insert([
            [
                'id' => 1,
                'word' => 'first',
                'instance_id' => 'A',
                'count' => 1,
            ],
            [
                'id' => 2,
                'word' => 'second',
                'instance_id' => 'B',
                'count' => 1,
            ],
        ]);

        $this->database->table('taggables')->insert([
            [
                'tag_id' => 1,
                'taggable_id' => 'shared',
            ],
            [
                'tag_id' => 2,
                'taggable_id' => 'shared',
            ],
        ]);

        $result = $this->handler->set('shared', [], 'B');

        self::assertSame([], $result->modelKeys());
        self::assertSame([1], $this->database->table('taggables')->pluck('tag_id')->all());
        self::assertSame(1, $this->database->table('tags')->where('id', 1)->value('count'));
        self::assertNull($this->database->table('tags')->where('id', 2)->first());
        self::assertSame([1], $this->handler->fetchByTaggable('shared', 'A')->modelKeys());
        self::assertSame([], $this->handler->fetchByTaggable('shared', 'B')->modelKeys());
    }

    public function test_scopes_attachments_and_skips_orphans(): void
    {
        $this->database->table('tags')->insert([
            [
                'id' => 1,
                'word' => 'first',
                'instance_id' => 'A',
            ],
            [
                'id' => 2,
                'word' => 'second',
                'instance_id' => 'B',
            ],
        ]);

        $this->database->table('taggables')->insert([
            [
                'tag_id' => 1,
                'taggable_id' => 'shared',
            ],
            [
                'tag_id' => 2,
                'taggable_id' => 'shared',
            ],
            [
                'tag_id' => 999,
                'taggable_id' => 'shared',
            ],
        ]);

        self::assertEqualsCanonicalizing(
            [
                1,
                2,
            ],
            $this->handler->fetchAttachedTags('shared')->modelKeys(),
        );

        self::assertSame([2], $this->handler->fetchAttachedTags('shared', 'B')->modelKeys());
    }

    public function test_sync_keeps_foreign_tags_on_bad_pivots(): void
    {
        $this->database->table('tags')->insert([
            'id' => 1,
            'word' => 'other site',
            'site_key' => 'other',
            'count' => 1,
        ]);

        $this->database->table('taggables')->insert([
            'tag_id' => 1,
            'taggable_id' => 'shared',
        ]);

        self::assertSame([], $this->handler->fetchByTaggable('shared')->modelKeys());

        $this->handler->set('shared', []);

        self::assertSame(1, $this->database->table('taggables')->count());
        self::assertSame(1, $this->database->table('tags')->value('count'));
    }

    public function test_standalone_lookups_scope_shared_instances_to_the_current_site(): void
    {
        foreach (['default', 'other'] as $id => $site) {
            $this->database->table('tags')->insert([
                'id' => $id + 1,
                'site_key' => $site,
                'instance_id' => 'shared',
                'word' => 'same',
                'decomposed' => 'same',
                'count' => 1,
            ]);
        }

        self::assertSame([1], $this->fetch->fetchSimilar('sam', instanceId: 'shared')->modelKeys());
        self::assertSame([1], $this->fetch->fetchByWords(['same'], 'shared')->modelKeys());
        self::assertSame([1], $this->fetch->fetchPopularWhole()->modelKeys());
    }

    public function test_word_lookup_respects_case_and_instance(): void
    {
        $this->database->table('tags')->insert([
            [
                'id' => 1,
                'word' => 'Laravel',
                'instance_id' => 'A',
            ],
            [
                'id' => 2,
                'word' => 'laravel',
                'instance_id' => 'A',
            ],
            [
                'id' => 3,
                'word' => 'Laravel',
                'instance_id' => 'B',
            ],
        ]);

        self::assertSame(
            [1],
            $this->handler->fetchByWords(
                [
                    'Laravel',
                    "missing'word",
                ],
                'A',
            )->modelKeys(),
        );

        self::assertEqualsCanonicalizing(
            [
                1,
                3,
            ],
            $this->handler->fetchByWords(['Laravel'])->modelKeys(),
        );

        self::assertSame([], $this->handler->fetchByWords([], 'A')->modelKeys());
    }

    public function test_popular_getter_ranks_by_usage(): void
    {
        $this->database->table('tags')->insert([
            [
                'id' => 1,
                'word' => 'first',
                'instance_id' => 'A',
                'count' => 2,
            ],
            [
                'id' => 2,
                'word' => 'second',
                'instance_id' => 'B',
                'count' => 5,
            ],
            [
                'id' => 3,
                'word' => 'third',
                'instance_id' => 'A',
                'count' => 5,
            ],
        ]);

        self::assertSame(
            [
                3,
                2,
            ],
            $this->handler->fetchPopularWhole(2)->modelKeys(),
        );

        self::assertSame(
            [
                3,
                2,
            ],
            $this->handler->fetchPopular(take: 2)->modelKeys(),
        );
    }

    public function test_reattach_keeps_counts_and_mixed_order(): void
    {
        $this->database->table('tags')->insert([
            [
                'id' => 1,
                'word' => 'first',
            ],
            [
                'id' => 2,
                'word' => 'second',
            ],
            [
                'id' => 3,
                'word' => 'third',
            ],
        ]);

        $tags = $this->fetch
            ->query()
            ->orderBy('id')
            ->get();

        $this->handler->attach('target', $tags->take(2));
        $this->handler->attach(
            'target',
            (function () use ($tags) {
                yield $tags[1];
                yield $tags[2];
                yield $tags[1];
                yield $tags[0];
            })(),
        );

        self::assertSame(
            [
                2,
                3,
                1,
            ],
            $this->handler->fetchByTaggable('target')->modelKeys(),
        );

        self::assertSame(
            [1, 1, 1],
            $this->database->table('tags')->orderBy('id')->pluck('count')->all(),
        );
    }

    public function test_attach_failure_rolls_back_pivots_and_counts(): void
    {
        $this->database->table('tags')->insert([
            [
                'id' => 1,
                'word' => 'first',
                'instance_id' => 'A',
            ],
            [
                'id' => 2,
                'word' => 'second',
                'instance_id' => 'A',
            ],
        ]);

        $this->database
            ->unprepared(
                'CREATE TRIGGER reject_second_tag BEFORE INSERT ON taggables '
                .'WHEN NEW.tag_id = 2 '
                ."BEGIN SELECT RAISE(ABORT, 'reject second tag'); END",
            );

        try {
            $this->handler->attach('target', $this->fetch->query()->orderBy('id')->get());

            self::fail('The second attachment must fail.');
        } catch (TagException $exception) {
            self::assertInstanceOf(QueryException::class, $exception->getPrevious());
            self::assertStringContainsString('reject second tag', $exception->getMessage());
        }

        self::assertSame(0, $this->database->table('taggables')->count());

        self::assertSame(
            [
                0,
                0,
            ],
            $this->database
                ->table('tags')
                ->orderBy('id')
                ->pluck('count')
                ->all(),
        );
    }

    public function test_jamo_prefix_matches_final_consonant_tag(): void
    {
        $decomposer = new SimpleDecomposer;

        $this->database->table('tags')->insert([
            [
                'id' => 1,
                'word' => '같이',
                'decomposed' => $decomposer->execute('같이'),
                'instance_id' => 'A',
            ],
        ]);

        self::assertSame(['같이'], $this->handler->similarWord('ㄱㅏㅌ', 15, 'A'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $this->previousFacadeApplication = Facade::getFacadeApplication();

        $app = new Container;
        Container::setInstance($app);
        Facade::setFacadeApplication($app);
        Facade::clearResolvedInstances();

        if (! class_exists('XeSite', false)) {
            class_alias(XeSite::class, 'XeSite');
        }

        $site = Mockery::mock();
        $site->shouldReceive('getCurrentSiteKey')->andReturn('default');
        $app->instance(SiteHandler::class, $site);

        $this->database = new SQLiteConnection(
            new PDO('sqlite::memory:'),
            '',
            '',
            ['driver' => 'sqlite'],
        );

        $this->database
            ->statement(
                'CREATE TABLE tags ('
                .'id INTEGER PRIMARY KEY, '
                .'word TEXT COLLATE NOCASE, '
                .'decomposed TEXT, '
                .'count INTEGER DEFAULT 0, '
                .'instance_id TEXT, '
                ."site_key TEXT DEFAULT 'default')",
            );

        $this->database
            ->statement(
                'CREATE TABLE taggables ('
                .'id INTEGER PRIMARY KEY, '
                .'tag_id INTEGER, '
                .'taggable_id TEXT, '
                .'position INTEGER DEFAULT 0, '
                .'created_at TEXT, '
                ."site_key TEXT DEFAULT 'default', "
                .'UNIQUE(tag_id, taggable_id))',
            );

        TagPersistenceTestTag::$database = new VirtualConnection(
            $this->database,
            Mockery::mock(ProxyManager::class),
        );

        $this->fetch = new readonly class extends FetchTagsAction
        {
            protected function newTagQuery(): TagBuilder
            {
                return TagPersistenceTestTag::query();
            }
        };

        $sync = new SyncTaggablesAction($this->fetch);
        $decomposer = new SimpleDecomposer;
        $normalizer = new TagWordNormalizer;
        $this->handler = new TagHandler(
            new ManageTagAction($this->fetch, $sync, $decomposer, $normalizer),
            $this->fetch,
            new FetchTaggablesAction,
            $sync,
            $decomposer,
            $normalizer,
        );
    }

    protected function tearDown(): void
    {
        TagPersistenceTestTag::$database = null;
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previousFacadeApplication);
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }
}

/**
 * Class TagPersistenceTestTag
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TagPersistenceTestTag extends Tag
{
    public static ?VirtualConnection $database = null;

    public function getConnection()
    {
        return self::$database;
    }
}
