<?php

/**
 * Class TransCacheTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Translation;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Database\SQLiteConnection;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PDO;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Translation\LangData;
use Xpressengine\Translation\TransCache;
use Xpressengine\Translation\TransCachedDatabase;

/**
 * Class TransCacheTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RequiresPhpExtension('pdo_sqlite')]
final class TransCacheTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private SQLiteConnection $database;

    private TransCachedDatabase $repository;

    public function test_rebuild_does_not_republish_stale_writes_at_destruction(): void
    {
        $store = new Repository(new ArrayStore);
        $cache = new TransCache($store, $this->repository);
        $cache->putLine('catalog', 'title', 'en', 'Old title');

        $this->database->table('translation')
            ->where('namespace', 'catalog')
            ->update(['value' => 'New title']);

        $data = new LangData;
        $data->setData([]);

        $cache->putLangData('catalog', $data);

        self::assertSame('New title', $cache->getLine('catalog', 'title', 'en'));

        unset($cache);

        $nextRequest = new TransCache($store, $this->repository);

        self::assertSame('New title', $nextRequest->getLine('catalog', 'title', 'en'));
    }

    public function test_writes_after_a_rebuild_remain_visible_in_the_next_request(): void
    {
        $store = new Repository(new ArrayStore);
        $cache = new TransCache($store, $this->repository);
        $cache->putLine('catalog', 'title', 'en', 'Old title');

        $data = new LangData;
        $data->setData([]);
        $cache->putLangData('catalog', $data);

        $cache->putLine('catalog', 'title', 'en', 'Latest title');

        self::assertSame('Latest title', $cache->getLine('catalog', 'title', 'en'));

        unset($cache);

        $nextRequest = new TransCache($store, $this->repository);

        self::assertSame('Latest title', $nextRequest->getLine('catalog', 'title', 'en'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->database = new SQLiteConnection(new PDO('sqlite::memory:'));
        $this->database
            ->statement(
                'CREATE TABLE translation ('
                .'id INTEGER PRIMARY KEY AUTOINCREMENT, '
                .'namespace TEXT, '
                .'item TEXT, '
                .'locale TEXT, '
                .'value TEXT, '
                .'multiline INTEGER)'
            );

        /** @var VirtualConnectionInterface&MockInterface $connection */
        $connection = Mockery::mock(VirtualConnectionInterface::class);
        $connection->shouldReceive('table')
            ->andReturnUsing(fn ($table) => $this->database->table($table));
        $this->repository = new TransCachedDatabase($connection);
    }
}
