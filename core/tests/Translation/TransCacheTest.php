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
        $store = new Repository(new ArrayStore);
        $cache = new TransCache($store, $this->repository);
        $cache->putLine('catalog', 'title', 'en', 'Old title');

        $this->database
            ->table('translation')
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

    public function test_post_rebuild_writes_survive_requests(): void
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

    public function test_user_keys_are_batched_and_never_published_in_the_catalog(): void
    {
        $store = new Repository(new ArrayStore);
        $store->forever('translator', json_enc(['user' => ['a' => ['ko' => 'old']]]));
        $cache = new TransCache($store, $this->repository);
        $cache->putLine('user', 'a', 'ko', '첫째');
        $cache->putLine('user', 'b', 'en', 'Second');
        $cache->putLine('catalog', 'a', 'ko', '제목');
        self::assertSame('제목', $cache->getLine('catalog', 'a', 'ko'));
        $catalog = $store->get('translator.catalog');
        self::assertSame(['catalog' => ['a' => ['ko' => '제목']]], json_dec($catalog, true));

        $this->database->enableQueryLog();
        $cache->preloadUsers(['user::a', 'user::b', 'user::a', 'user::missing', null, 'catalog::a']);
        self::assertSame('첫째', $cache->getLine('user', 'a', 'ko'));
        self::assertSame('Second', $cache->getLine('user', 'b', 'en'));
        self::assertNull($cache->getLine('user', 'missing', 'ko'));
        $cache->preloadUsers(['user::a', 'user::missing']);
        self::assertCount(1, $this->database->getQueryLog());

        $cache->putLine('user', 'a', 'ko', '변경');
        self::assertSame('변경', $cache->getLine('user', 'a', 'ko'));
        unset($cache);
        self::assertSame($catalog, $store->get('translator.catalog'));

        $this->repository->putLine('user', 'a', 'ko', '다음 요청', false, true);
        self::assertSame('다음 요청', (new TransCache($store, $this->repository))->getLine('user', 'a', 'ko'));
    }

    public function test_edits_keep_legacy_text_and_publish_on_commit(): void
    {
        $previous = Container::getInstance();
        $container = new Container;
        $cache = new TransCache(new Repository(new ArrayStore), $this->repository);

        $translator = new Translator(
            [
                'locales' => [
                    'ko',
                    'en',
                ],
                'localeTexts' => [],
            ],
            new Keygen,
            $cache,
            new LangFileLoader(new \Illuminate\Filesystem\Filesystem),
            new LangURLLoader,
        );

        $container->instance(Translator::class, $translator);
        Container::setInstance($container);

        try {
            $product = new class extends DynamicModel
            {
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

            $translator->save('user::other', 'ko', '기타');
            $other = clone $product;
            $other->setRawAttributes(['title' => 'user::other'], true);
            $cache->flush();
            $this->database->enableQueryLog();
            $products = $product->newCollection([$product, $other]);
            self::assertSame(['Camera', '기타'], $products->pluck('title')->all());
            self::assertCount(1, $this->database->getQueryLog());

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
        $this->database->setTransactionManager(new DatabaseTransactionsManager);
        $connection->shouldReceive('transactionLevel')
            ->andReturnUsing($this->database->transactionLevel(...));
        $connection->shouldReceive('afterCommit')
            ->andReturnUsing($this->database->afterCommit(...));
        $connection->shouldReceive('table')
            ->andReturnUsing(fn ($table) => $this->database->table($table));

        $this->repository = new TransCachedDatabase($connection);
    }
}
