<?php

/**
 * Class TransCacheTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Translation;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Database\SQLiteConnection;
use InvalidArgumentException;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PDO;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Xpressengine\Database\Eloquent\DynamicModel;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Translation\LangData;
use Xpressengine\Translation\Loaders\LangFileLoader;
use Xpressengine\Translation\Loaders\LangURLLoader;
use Xpressengine\Translation\TransCache;
use Xpressengine\Translation\TransCachedDatabase;
use Xpressengine\Translation\Translator;

/**
 * Class TransCacheTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RequiresPhpExtension('pdo_sqlite')]
final class TransCacheTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private SQLiteConnection $database;

    private TransCachedDatabase $repository;

    public function test_rebuild_prevents_stale_destructor_writes(): void
    {
        $store = new Repository(new ArrayStore());
        $cache = new TransCache($store, $this->repository);
        $cache->putLine('catalog', 'title', 'en', 'Old title');

        $this->database
            ->table('translation')
            ->where('namespace', 'catalog')
            ->update(['value' => 'New title']);

        $data = new LangData();
        $data->setData([]);

        $cache->putLangData('catalog', $data);

        self::assertSame('New title', $cache->getLine('catalog', 'title', 'en'));

        unset($cache);

        $nextRequest = new TransCache($store, $this->repository);

        self::assertSame('New title', $nextRequest->getLine('catalog', 'title', 'en'));
    }

    public function test_post_rebuild_writes_survive_requests(): void
    {
        $store = new Repository(new ArrayStore());
        $cache = new TransCache($store, $this->repository);
        $cache->putLine('catalog', 'title', 'en', 'Old title');

        $data = new LangData();
        $data->setData([]);
        $cache->putLangData('catalog', $data);

        $cache->putLine('catalog', 'title', 'en', 'Latest title');

        self::assertSame('Latest title', $cache->getLine('catalog', 'title', 'en'));

        unset($cache);

        $nextRequest = new TransCache($store, $this->repository);

        self::assertSame('Latest title', $nextRequest->getLine('catalog', 'title', 'en'));
    }

    public function test_edits_keep_legacy_text_and_publish_on_commit(): void
    {
        $previous = Container::getInstance();
        $container = new Container();
        $cache = new TransCache(new Repository(new ArrayStore()), $this->repository);

        $translator = new Translator(
            [
                'locales' => [
                    'ko',
                    'en',
                ],
                'localeTexts' => [],
            ],
            new Keygen(),
            $cache,
            new LangFileLoader(new \Illuminate\Filesystem\Filesystem()),
            new LangURLLoader(),
        );

        $container->instance(Translator::class, $translator);
        Container::setInstance($container);

        try {
            $product = new class () extends DynamicModel {
                protected array $translatable = ['title'];
            };

            $product->exists = true;
            $product->setRawAttributes(['title' => '카메라'], true);
            $translator->setLocale('en');
            $this->database->transaction(fn () => $product->saveTranslations([
                'translations' => [
                    'en' => [
                        'title' => 'Camera',
                    ],
                ],
            ]));

            $product->syncOriginal();
            $key = $product->title_lang_key;

            self::assertStringStartsWith('user::', $key);
            self::assertSame('Camera', $product->title);
            self::assertSame('카메라', $product->trans('title', 'ko'));

            $this->database->beginTransaction();

            $product->saveTranslations([
                'translations' => [
                    'en' => [
                        'title' => 'Draft',
                    ],
                ],
            ]);

            self::assertSame('Draft', $product->title);

            $this->database->rollBack();

            self::assertSame('Camera', $product->title);

            $this->database->transaction(fn () => $product->saveTranslations([
                'translations' => [
                    'en' => [
                        'title' => null,
                    ],
                ],
            ]));

            self::assertSame($key, $product->title_lang_key);
            self::assertSame(['ko' => '카메라'], $product->transAll('title'));
            self::assertSame('카메라', $product->title);

            $this->expectException(InvalidArgumentException::class);

            $this->database->transaction(fn () => $product->saveTranslations(['title' => 'user::forged']));
        } finally {
            Container::setInstance($previous);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->database = new SQLiteConnection(
            new PDO('sqlite::memory:'),
            config: ['name' => 'translations'],
        );

        $this->database
            ->statement(
                'CREATE TABLE translation ('
                .'id INTEGER PRIMARY KEY AUTOINCREMENT, '
                .'namespace TEXT, '
                .'item TEXT, '
                .'locale TEXT, '
                .'value TEXT, '
                .'multiline INTEGER, UNIQUE(namespace, item, locale))',
            );

        /** @var VirtualConnectionInterface&MockInterface $connection */
        $connection = Mockery::mock(VirtualConnectionInterface::class);
        $this->database->setTransactionManager(new DatabaseTransactionsManager());
        $connection->shouldReceive('transactionLevel')
            ->andReturnUsing($this->database->transactionLevel(...));
        $connection->shouldReceive('afterCommit')
            ->andReturnUsing($this->database->afterCommit(...));
        $connection->shouldReceive('table')
            ->andReturnUsing(fn ($table) => $this->database->table($table));

        $this->repository = new TransCachedDatabase($connection);
    }
}
