<?php

/**
 * Class TranslationCatalogTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Feature;

use App\Console\Commands\Translation\ImportTranslationsCommand;
use App\Facades\XeLang;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\QueryException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\Support\DatabaseTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\Repositories\CacheDecorator;
use Xpressengine\Config\Repositories\DatabaseRepository;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Migrations\ConfigMigration;
use Xpressengine\Migrations\TranslationMigration;
use Xpressengine\Translation\Loaders\LangFileLoader;
use Xpressengine\Translation\Loaders\LangURLLoader;
use Xpressengine\Translation\TransCache;
use Xpressengine\Translation\TransCachedDatabase;
use Xpressengine\Translation\TranslationCatalog;
use Xpressengine\Translation\Translator;

/**
 * Class TranslationCatalogTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TranslationCatalogTest extends DatabaseTestCase
{
    private const string CATALOG_NAMESPACE = 'catalog_test';

    private string $directory;

    private Translator $translator;

    private Repository $cache;

    #[Test]
    public function core_migration_only_imports_missing_locale_pairs(): void
    {
        $this->app->instance('files', new Filesystem);
        $this->app->useLangPath($this->directory);
        $this->writeCatalog(['title' => ['ko' => '제목', 'en' => 'Title']], 'common.php');
        mkdir($this->directory.'/en');
        $this->writeCatalog(['required' => 'Required'], 'en/validation.php');
        $migration = new TranslationMigration;

        self::assertFalse($migration->checkUpdated());
        $migration->update();
        self::assertTrue($migration->checkUpdated());
        $this->translator->save('xe::title', 'en', 'Custom');
        self::assertTrue($migration->checkUpdated());

        $this->db->table('translation')->where('namespace', 'laravel')->where('item', 'validation.required')->delete();
        self::assertFalse($migration->checkUpdated());
        $migration->update();
        self::assertSame('Custom', $this->translator->get('xe::title', [], 'en'));
        self::assertSame('Required', $this->translator->get('laravel::validation.required', [], 'en'));
        self::assertTrue($migration->checkUpdated());
    }

    #[Test]
    public function updatesOnlyUnmodifiedTranslations(): void
    {
        $this->writeCatalog([
            'product.title' => [
                'ko' => '상품',
                'en' => 'Product',
            ],
            'product.description' => [
                'ko' => '설명',
                'en' => 'Description',
            ],
        ]);

        $this->catalog()->sync();
        $this->translator->save('catalog_test::product.title', 'ko', '운영자 상품 이름');
        $this->translator->save('catalog_test::product.description', 'en', '');

        self::assertSame(
            'Product',
            $this->translator->get('catalog_test::product.title', [], 'en'),
        );

        $this->writeCatalog([
            'product.title' => [
                'ko' => '새 상품명',
                'en' => 'New product',
            ],
            'product.description' => [
                'ko' => '새 설명',
                'en' => 'New description',
            ],
        ]);

        self::assertFalse($this->catalog()->isCurrent());

        $this->catalog()->sync();

        self::assertTrue($this->catalog()->isCurrent());
        self::assertSame(
            '운영자 상품 이름',
            $this->translator->get('catalog_test::product.title', [], 'ko'),
        );
        self::assertSame(
            'New product',
            $this->translator->get('catalog_test::product.title', [], 'en'),
        );
        self::assertSame(
            '새 설명',
            $this->translator->get('catalog_test::product.description', [], 'ko'),
        );
        self::assertSame('', $this->stored('product.description', 'en'));
    }

    #[Test]
    public function restoresMissingLocalesDespiteCachedFallbacks(): void
    {
        $this->writeCatalog([
            'product.title' => [
                'ko' => '상품',
                'en' => 'Product',
                'ja' => '商品',
            ],
        ]);

        $this->catalog()->sync();
        $this->translator->save('catalog_test::product.title', 'ko', '운영자 상품 이름');
        $this->translator->save('catalog_test::merchant.extra', 'en', 'Merchant text');

        self::assertSame(
            'Product',
            $this->translator->get('catalog_test::product.title', [], 'en'),
        );

        $this->db
            ->table('translation')
            ->where('namespace', self::CATALOG_NAMESPACE)
            ->where('item', 'product.title')
            ->where('locale', 'en')
            ->delete();

        self::assertFalse($this->catalog()->isCurrent());

        $this->catalog()->sync();

        self::assertTrue($this->catalog()->isCurrent());
        self::assertSame(
            'Product',
            $this->translator->get('catalog_test::product.title', [], 'en'),
        );
        self::assertSame('商品', $this->stored('product.title', 'ja'));
        self::assertSame('운영자 상품 이름', $this->stored('product.title', 'ko'));
        self::assertSame('Merchant text', $this->stored('merchant.extra', 'en'));
    }

    #[Test]
    public function adoptsExistingTranslationsWithoutOverwriting(): void
    {
        $this->translator->save('catalog_test::product.title', 'ko', '이전 사이트 문구');
        $this->translator->save(
            'catalog_test::product.title',
            'en',
            'Legacy custom title',
        );

        $this->writeCatalog([
            'product.title' => [
                'ko' => '새 상품',
                'en' => 'New product',
            ],
        ]);

        $this->app
            ->make(ConfigManager::class)
            ->set(
                'catalog_test-translation',
                ['revision' => 'old-format'],
                siteKey: 'default',
            );

        $this->catalog()->sync();

        self::assertTrue($this->catalog()->isCurrent());
        self::assertSame('이전 사이트 문구', $this->stored('product.title', 'ko'));
        self::assertSame('Legacy custom title', $this->stored('product.title', 'en'));
    }

    #[Test]
    public function skipsWritesForReorderedCatalogs(): void
    {
        $this->writeCatalog([
            'product.title' => [
                'ko' => '상품',
                'en' => 'Product',
            ],
            'product.description' => [
                'ko' => '설명',
                'en' => 'Description',
            ],
        ]);

        $this->catalog()->sync();

        $this->writeCatalog([
            'product.description' => [
                'en' => 'Description',
                'ko' => '설명',
            ],
            'product.title' => [
                'en' => 'Product',
                'ko' => '상품',
            ],
        ]);

        self::assertTrue($this->catalog()->isCurrent());

        $this->cache->forever('translator.catalog', 'untouched');
        $this->db->enableQueryLog();
        $this->db->flushQueryLog();

        self::assertTrue($this->catalog()->isCurrent());

        $this->catalog()->sync();

        self::assertSame('untouched', $this->cache->get('translator.catalog'));

        $writes = array_filter(
            $this->db->getQueryLog(),
            static fn (array $query): bool => preg_match(
                '/^\s*(insert|update|delete)\b/i',
                $query['query'],
            ) === 1,
        );

        self::assertSame([], array_values($writes));
    }

    #[Test]
    public function rollsBackFailedSyncAndAllowsRetry(): void
    {
        $this->writeCatalog([
            'product.title' => [
                'ko' => '상품',
                'en' => 'Product',
            ],
        ]);

        $this->catalog()->sync();

        self::assertSame(
            'Product',
            $this->translator->get('catalog_test::product.title', [], 'en'),
        );

        $state = $this->app
            ->make(ConfigManager::class)
            ->get('catalog_test-translation', siteKey: 'default')
            ->all();

        $this->writeCatalog([
            'product.title' => [
                'ko' => '새 상품',
                'en' => 'New product',
            ],
        ]);

        $this->db->statement("CREATE TRIGGER reject_catalog_snapshot BEFORE UPDATE ON config WHEN NEW.name = 'catalog_test-translation' BEGIN SELECT RAISE(ABORT, 'catalog state failure'); END");

        try {
            $this->catalog()->sync();

            self::fail('Expected the completion state write to fail.');
        } catch (QueryException $exception) {
            self::assertStringContainsString(
                'catalog state failure',
                $exception->getMessage(),
            );
        } finally {
            $this->db->statement('DROP TRIGGER reject_catalog_snapshot');
        }

        self::assertSame('Product', $this->stored('product.title', 'en'));

        self::assertSame(
            'Product',
            $this->translator->get('catalog_test::product.title', [], 'en'),
        );
        self::assertSame(
            $state,
            $this->app
                ->make(ConfigManager::class)
                ->get('catalog_test-translation', siteKey: 'default')
                ->all(),
        );
        self::assertFalse($this->catalog()->isCurrent());

        $this->catalog()->sync();

        self::assertTrue($this->catalog()->isCurrent());
        self::assertSame(
            'New product',
            $this->translator->get('catalog_test::product.title', [], 'en'),
        );
    }

    #[Test]
    #[TestWith([true])]
    #[TestWith([false])]
    public function refreshesCacheAfterOutermostCommit(bool $commit): void
    {
        $this->writeCatalog([
            'product.title' => [
                'ko' => '상품',
                'en' => 'Product',
            ],
        ]);

        $this->catalog()->sync();

        self::assertSame(
            'Product',
            $this->translator->get('catalog_test::product.title', [], 'en'),
        );

        $this->writeCatalog([
            'product.title' => [
                'ko' => '새 상품',
                'en' => 'New product',
            ],
        ]);

        try {
            $this->db->transaction(function () use ($commit): void {
                $this->catalog()->sync();

                self::assertSame(
                    'Product',
                    $this->translator->get('catalog_test::product.title', [], 'en'),
                );

                if (! $commit) {
                    throw new RuntimeException('Rollback catalog upgrade');
                }
            });
        } catch (RuntimeException $exception) {
            self::assertSame('Rollback catalog upgrade', $exception->getMessage());
        }

        $expected = $commit ? 'New product' : 'Product';

        self::assertSame($expected, $this->stored('product.title', 'en'));
        self::assertSame(
            $expected,
            $this->translator->get('catalog_test::product.title', [], 'en'),
        );
        self::assertSame($commit, $this->catalog()->isCurrent());
    }

    #[Test]
    #[TestWith([
        [],
    ])]
    #[TestWith([
        [
            'product.title' => [],
        ],
    ])]
    #[TestWith([
        [
            'product.title' => [
                'ko' => '상품',
                'en' => ' ',
            ],
        ],
    ])]
    #[TestWith([
        [
            'product.title' => [
                'ko' => '상품',
                'en' => 12,
            ],
        ],
    ])]
    #[TestWith(['not a catalog'])]
    public function rejectsInvalidCatalogsBeforeWriting(mixed $messages): void
    {
        $this->writeCatalog($messages);

        try {
            $this->catalog()->sync();

            self::fail('Expected an invalid catalog to be rejected.');
        } catch (LogicException) {
            self::assertSame(
                0,
                $this->db
                    ->table('translation')
                    ->where('namespace', self::CATALOG_NAMESPACE)
                    ->count(),
            );
            self::assertNull($this->app
                ->make(ConfigManager::class)
                ->get('catalog_test-translation', siteKey: 'default'));
        }
    }

    #[Test]
    public function rejectsDuplicateKeysAcrossFiles(): void
    {
        $messages = [
            'product.title' => [
                'ko' => '상품',
                'en' => 'Product',
            ],
        ];
        $this->writeCatalog($messages);
        $this->writeCatalog($messages, 'duplicates.php');

        try {
            $this->catalog()->sync();

            self::fail('Expected a duplicate key to be rejected.');
        } catch (LogicException $exception) {
            self::assertStringContainsString('Duplicate', $exception->getMessage());
            self::assertSame(
                0,
                $this->db
                    ->table('translation')
                    ->where('namespace', self::CATALOG_NAMESPACE)
                    ->count(),
            );
        }
    }

    #[Test]
    public function adoptsLegacyDefaultsOnceAndKeepsRemovedKeys(): void
    {
        $this->translator->save('catalog_test::post.write', 'ko', '글 작성');

        $this->writeCatalog([
            'post.write' => [
                'ko' => '글쓰기',
            ],
            'removed' => [
                'ko' => '기존',
            ],
        ]);

        $previous = [
            'post.write' => [
                'ko' => '글 작성',
            ],
        ];
        $this->catalog()
            ->previousDefaults($previous)
            ->sync();

        self::assertSame('글쓰기', $this->stored('post.write', 'ko'));

        $this->translator->save('catalog_test::post.write', 'ko', '글 작성');

        $this->writeCatalog([
            'post.write' => [
                'ko' => '새 글',
            ],
        ]);

        $this->catalog()
            ->previousDefaults($previous)
            ->sync();

        self::assertSame('글 작성', $this->stored('post.write', 'ko'));
        self::assertSame('기존', $this->stored('removed', 'ko'));
        self::assertTrue($this->catalog()->previousDefaults($previous)->isCurrent());
    }

    #[Test]
    public function syncsPluginCatalogWithoutFilenamePrefixes(): void
    {
        $this->writeCatalog([
            'post.write' => [
                'ko' => '작성',
            ],
        ]);

        $this->writeCatalog(
            [
                'post.read' => [
                    'en' => 'Read',
                ],
            ],
            'other.php',
        );

        try {
            $application = new Application(dirname($this->directory, 3));

            foreach ([
                'path.plugins',
                ConfigManager::class,
                DatabaseHandler::class,
            ] as $key) {
                $application->instance($key, $this->app->make($key));
            }

            $command = new ImportTranslationsCommand($this->translator, new Filesystem);
            $command->setLaravel($application);
            $tester = new CommandTester($command);

            self::assertSame(
                0,
                $tester->execute(['name' => self::CATALOG_NAMESPACE, '--sync' => true]),
            );
        } finally {
            Container::setInstance($this->app);
        }

        self::assertSame('작성', $this->stored('post.write', 'ko'));

        self::assertSame('Read', $this->stored('post.read', 'en'));
        self::assertTrue($this->catalog()->isCurrent());
    }

    #[Test]
    public function acceptsOnlyCompleteLanguageDirectories(): void
    {
        $path = dirname($this->directory).'/resources/lang';
        mkdir($path.'/partial', 0700, true);

        $this->writeCatalog([
            'single' => [
                'ja' => '新規',
            ],
        ]);

        copy($this->directory.'/messages.php', $path.'/messages.php');
        copy($this->directory.'/messages.php', $path.'/partial/messages.php');
        $catalog = XeLang::catalog(self::CATALOG_NAMESPACE, $path);

        self::assertFalse($catalog->isCurrent());
        self::assertSame(0, $this->db->table('config')->count());
        self::assertSame(0, $this->db->table('translation')->count());

        $catalog->sync();

        self::assertSame('新規', $this->stored('single', 'ja'));

        $this->expectException(LogicException::class);

        XeLang::catalog(self::CATALOG_NAMESPACE, $path.'/partial')->sync();
    }

    #[Test]
    public function rejectsUserNamespaceEvenWithAnInstalledDirectory(): void
    {
        $this->writeCatalog([
            'label' => [
                'en' => 'Label',
            ],
        ]);
        $user = dirname($this->directory, 2).'/user';
        rename(dirname($this->directory), $user);

        $this->expectException(LogicException::class);

        XeLang::catalog('user', $user.'/langs')->sync();
    }

    #[Test]
    public function rejectsLinkedFilesBeforeExecutingThem(): void
    {
        $this->writeCatalog([
            'post.write' => [
                'ko' => '작성',
            ],
        ]);

        file_put_contents(
            dirname($this->directory).'/outside.php',
            '<?php throw new RuntimeException;',
        );

        symlink('../outside.php', $this->directory.'/linked.php');

        $this->expectException(LogicException::class);

        $this->catalog()->sync();
    }

    protected function setUp(): void
    {
        parent::setUp();

        (new ConfigMigration)->install();
        (new TranslationMigration)->install();
        $connection = $this->app->make(DatabaseHandler::class)->connection();
        $this->cache = new Repository(new ArrayStore);
        $this->app->instance(ConfigManager::class, new ConfigManager(
            new CacheDecorator(new DatabaseRepository($connection), $this->cache),
        ));

        $this->translator = new Translator(
            [
                'locales' => [
                    'ko',
                    'en',
                ],
                'localeTexts' => [],
            ],
            new Keygen,
            new TransCache($this->cache, new TransCachedDatabase($connection)),
            new LangFileLoader(new Filesystem),
            new LangURLLoader,
        );

        $this->app->instance(Translator::class, $this->translator);
        $root = realpath(sys_get_temp_dir()).'/translation-catalog-'.bin2hex(random_bytes(8));
        $this->app->instance('path.plugins', $root.'/plugins');
        $this->directory = $root.'/plugins/'.self::CATALOG_NAMESPACE.'/langs';
        (new Filesystem)->makeDirectory($this->directory, 0700, true);
    }

    protected function tearDown(): void
    {
        try {
            (new Filesystem)->deleteDirectory(dirname($this->directory, 3));
        } finally {
            parent::tearDown();
        }
    }

    private function catalog(): TranslationCatalog
    {
        return XeLang::catalog(self::CATALOG_NAMESPACE, $this->directory);
    }

    private function writeCatalog(mixed $messages, string $filename = 'messages.php'): void
    {
        file_put_contents(
            $this->directory.'/'.$filename,
            '<?php return '.var_export($messages, true).';',
        );
    }

    private function stored(string $item, string $locale): ?string
    {
        return $this->db
            ->table('translation')
            ->where('namespace', self::CATALOG_NAMESPACE)
            ->where('item', $item)
            ->where('locale', $locale)
            ->value('value');
    }
}
