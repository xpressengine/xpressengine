<?php

/**
 * Class TagSearchTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Tag;

use Illuminate\Database\SQLiteConnection;
use PDO;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Xpressengine\Tag\Actions\FetchTaggablesAction;
use Xpressengine\Tag\Actions\FetchTagsAction;
use Xpressengine\Tag\Actions\ManageTagAction;
use Xpressengine\Tag\Actions\SyncTaggablesAction;
use Xpressengine\Tag\Decomposers\SimpleDecomposer;
use Xpressengine\Tag\Models\Builders\TagBuilder;
use Xpressengine\Tag\Support\TagWordNormalizer;
use Xpressengine\Tag\Tag;
use Xpressengine\Tag\TagHandler;

/**
 * Class TagSearchTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TagSearchTest extends TestCase
{
    #[RequiresPhpExtension('pdo_sqlite')]
    public function test_autocomplete_treats_sql_symbols_literally(): void
    {
        $connection = new SQLiteConnection(new PDO('sqlite::memory:'));
        $connection->statement(
            'CREATE TABLE tags (id INTEGER PRIMARY KEY, word TEXT, decomposed TEXT, count INTEGER, instance_id TEXT)',
        );

        $connection->table('tags')->insert([
            [
                'word' => 'literal',
                'decomposed' => 'a%_!tail',
                'count' => 1,
                'instance_id' => 'board',
            ],
            [
                'word' => 'wildcard',
                'decomposed' => 'anything',
                'count' => 100,
                'instance_id' => 'board',
            ],
            [
                'word' => 'other board',
                'decomposed' => 'a%_!tail',
                'count' => 200,
                'instance_id' => 'other',
            ],
        ]);

        TagSearchTestTag::$database = $connection;

        $fetch = new readonly class ($connection) extends FetchTagsAction {
            public function __construct(
                private readonly SQLiteConnection $connection,
            ) {
            }

            public function query(): TagBuilder
            {
                return (new TagBuilder($this->connection->table('tags')))
                    ->setModel(new TagSearchTestTag());
            }
        };

        try {
            self::assertSame(['literal'], $fetch
                ->fetchSimilar(
                    'a%_!',
                    15,
                    'board',
                )
                ->pluck('word')
                ->all());

            $sync = new SyncTaggablesAction($fetch);
            $decomposer = new SimpleDecomposer();
            $normalizer = new TagWordNormalizer();
            $handler = new TagHandler(
                new ManageTagAction($fetch, $sync, $decomposer, $normalizer),
                $fetch,
                new FetchTaggablesAction(),
                $sync,
                $decomposer,
                $normalizer,
            );

            self::assertSame(['literal'], $handler->similarWord('a%_!', 15, 'board'));
            self::assertSame(['other board'], $handler->similarWord('a%_!', 1));
        } finally {
            TagSearchTestTag::$database = null;
        }
    }
}

/**
 * Class TagSearchTestTag
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Tag
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TagSearchTestTag extends Tag
{
    public static ?SQLiteConnection $database = null;

    public function getConnection()
    {
        return self::$database;
    }
}
