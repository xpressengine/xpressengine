<?php

/**
 * Class PermissionBulkTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Permission;

use App\Facades\XePermission;
use App\Facades\XeSite;
use Closure;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Container\Container;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Http\Request;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PDO;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Xpressengine\Database\ProxyManager;
use Xpressengine\Database\VirtualConnection;
use Xpressengine\Permission\Factories\InspectFactory;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Permission\PermissionSupport;
use Xpressengine\Permission\Policies\PermissionPolicy;
use Xpressengine\Permission\Repositories\CacheDecorator;
use Xpressengine\Permission\Repositories\DatabaseRepository;
use Xpressengine\Permission\Repositories\MemoryDecorator;
use Xpressengine\Permission\Stores\InspectStore;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\Repositories\VirtualGroupRepositoryInterface;

/**
 * Class PermissionBulkTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RequiresPhpExtension('pdo_sqlite')]
final class PermissionBulkTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private SQLiteConnection $database;

    private DatabaseRepository $repository;

    public function test_lookup_respects_site_and_ancestor_grants(): void
    {
        $handler = new PermissionHandler($this->repository);

        $permissions = $handler->getManyWithNames(
            [
                'board.news.item',
                'missing',
                'board.news',
            ],
            'A',
        );

        self::assertEqualsCanonicalizing(
            [
                'board.news.item',
                'board.news',
            ],
            $permissions->keys()->all(),
        );

        $item = $permissions['board.news.item'];

        self::assertSame('board.news', $item->getParent()->name);
        self::assertSame('board', $item->getParent()->getParent()->name);
        self::assertNull($item->pure('read'));
        self::assertSame(['rating' => 'manager'], $item['write']);
        self::assertSame(['rating' => 'super'], $item['delete']);
        self::assertSame([], $handler->getManyWithNames([], 'A')->all());
        self::assertSame([], $handler->getManyWithNames(['board.news.item'], 'B')->all());

        $container = new Container;
        $container->instance(
            VirtualGroupRepositoryInterface::class,
            Mockery::mock(VirtualGroupRepositoryInterface::class),
        );

        $policy = new PermissionPolicy(new InspectFactory($container, new InspectStore));
        $guest = new Guest;

        self::assertTrue($policy->read($guest, $item));
        self::assertFalse($policy->write($guest, $item));
        self::assertFalse($policy->read(
            $guest,
            $handler->getManyWithNames(
                ['board.news'],
                'B',
            )['board.news'],
        ));
        self::assertFalse($policy->undefined($guest, $item));
    }

    public function test_explicit_denial_survives_other_action_changes_until_removed(): void
    {
        $handler = new PermissionHandler($this->repository);
        $grant = (new Grant)->setAction('read', [])
            ->addAction('write', [])
            ->addActionOption('write', Grant::GROUP_TYPE, ['staff'])
            ->setActionOption('edit', Grant::USER_TYPE, ['member']);
        $handler->register('board.news', $grant, 'A');
        self::assertSame([], $handler->get('board.news', 'A')['read']);

        $handler->register('board.news', $grant->setAction('read', null), 'A');
        self::assertSame(['rating' => 'guest'], $handler->get('board.news', 'A')['read']);
    }

    public function test_cache_fill_started_before_revocation_cannot_republish_old_grants(): void
    {
        $cache = new class(new ArrayStore) extends CacheRepository
        {
            public ?Closure $beforeFill = null;

            public function put($key, $value, $ttl = null)
            {
                if (is_array($value) && $this->beforeFill !== null) {
                    $revoke = $this->beforeFill;
                    $this->beforeFill = null;
                    $revoke();
                }

                return parent::put($key, $value, $ttl);
            }
        };
        $reader = new PermissionHandler(new CacheDecorator($this->repository, $cache));
        $writer = new PermissionHandler(new CacheDecorator($this->repository, $cache));
        $cache->beforeFill = fn () => $writer->register('board', (new Grant)->setAction('read', []), 'A');

        $reader->get('board.news', 'A');
        self::assertSame([], $reader->get('board.news', 'A')['read']);
        $fresh = new PermissionHandler(new CacheDecorator($this->repository, $cache));
        self::assertSame([], $fresh->get('board.news', 'A')['read']);
    }

    public function test_permission_cache_tracks_commits_and_ignores_rolled_back_writes(): void
    {
        $this->database->setTransactionManager(new \Illuminate\Database\DatabaseTransactionsManager);
        $cache = new CacheRepository(new ArrayStore);
        $reader = new PermissionHandler(new CacheDecorator($this->repository, $cache));
        $writer = new PermissionHandler(new CacheDecorator($this->repository, $cache));
        $read = static fn () => $reader->get('board.news', 'A')['read'];
        self::assertSame(['rating' => 'guest'], $read());

        $this->database->beginTransaction();
        $writer->register('board', (new Grant)->setAction('read', []), 'A');
        self::assertSame([], $read());
        $this->database->rollBack();
        self::assertSame(['rating' => 'guest'], $read());

        $this->database->beginTransaction();
        $writer->register('board', (new Grant)->setAction('read', []), 'A');
        $this->database->commit();
        self::assertSame([], $read());
    }

    public function test_cache_isolates_site_reads_and_writes(): void
    {
        $cache = new CacheRepository(new ArrayStore);
        $handler = new PermissionHandler(new CacheDecorator($this->repository, $cache));

        self::assertSame(
            ['rating' => 'guest'],
            $handler->getManyWithNames(
                [
                    'board.news',
                    'missing',
                ],
                'A',
            )['board.news']['read'],
        );
        self::assertSame(
            ['rating' => 'user'],
            $handler->getManyWithNames(['board.news'], 'B')['board.news']['read'],
        );

        $handler = new PermissionHandler(new CacheDecorator($this->repository, $cache));

        self::assertSame(
            ['rating' => 'guest'],
            $handler->getManyWithNames(['board.news'], 'A')['board.news']['read'],
        );

        $handler->register(
            'board',
            (new Grant)->setAction('read', [Grant::RATING_TYPE => 'manager']),
            'A',
        );

        self::assertSame(
            ['rating' => 'manager'],
            $handler->getManyWithNames(
                ['board.news'],
                'A',
            )['board.news']['read'],
        );
        self::assertSame(
            ['rating' => 'user'],
            $handler->getManyWithNames(['board.news'], 'B')['board.news']['read'],
        );

        $handler = new PermissionHandler(new CacheDecorator($this->repository, $cache));

        self::assertSame(
            ['rating' => 'manager'],
            $handler->getManyWithNames(
                ['board.news'],
                'A',
            )['board.news']['read'],
        );
        self::assertSame(
            ['rating' => 'user'],
            $handler->getManyWithNames(['board.news'], 'B')['board.news']['read'],
        );
    }

    public function test_cache_separates_keys_and_expires_misses(): void
    {
        $handler = new PermissionHandler(new MemoryDecorator($this->repository));

        self::assertSame([], $handler->getManyWithNames(['board|board.news'], 'A')->all());
        self::assertEqualsCanonicalizing(
            ['board', 'board.news'],
            $handler->getManyWithNames(['board', 'board.news'], 'A')->keys()->all(),
        );

        self::assertNull($handler->get('board.archive', 'A'));
        self::assertSame([], $handler->getManyWithNames(['board.archive'], 'A')->all());

        $handler->register(
            'board.archive',
            (new Grant)->setAction('read', [Grant::RATING_TYPE => 'manager']),
            'A',
        );

        self::assertSame(
            ['rating' => 'manager'],
            $handler->get('board.archive', 'A')['read'],
        );
        self::assertSame(
            ['board.archive'],
            $handler->getManyWithNames(['board.archive'], 'A')->keys()->all(),
        );
        self::assertNull($handler->get('board.archive', 'B'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_array_input_saves_grants_and_inheritance(): void
    {
        $previous = Container::getInstance();
        $app = new Container;
        $handler = new PermissionHandler($this->repository);
        XePermission::swap($handler);
        Container::setInstance($app);

        $support = new class
        {
            use PermissionSupport;
        };

        try {
            $saved = $support->permissionRegisterArray(
                [
                    'writeMode' => 'inherit',
                    'writeRating' => 'super',
                    'editMode' => 'manual',
                    'editRating' => 'user',
                    'editGroup' => 'editors,,0',
                    'editUser' => [
                        'member',
                        '',
                        0,
                    ],
                    'editExcept' => 'blocked,,other',
                    'editExceptGroup' => [
                        'suspended',
                    ],
                    'editVGroup' => [
                        'subscribers',
                    ],
                    'editUnknown' => [
                        'injected',
                    ],
                    'deleteRating' => 'guest',
                ],
                'board.news',
                [
                    'write',
                    'edit',
                ],
                'A',
            );

            self::assertInstanceOf(Permission::class, $saved);
            self::assertSame('A', $saved->site_key);

            $loaded = $handler->get('board.news', 'A');

            self::assertNull($loaded->pure('write'));
            self::assertSame(['rating' => 'user'], $loaded['write']);

            self::assertSame(
                [
                    'rating' => 'user',
                    'group' => [
                        'editors',
                        '0',
                    ],
                    'user' => [
                        'member',
                        0,
                    ],
                    'except' => [
                        'blocked',
                        'other',
                    ],
                    'exceptGroup' => [
                        'suspended',
                    ],
                    'vgroup' => [
                        'subscribers',
                    ],
                ],
                $loaded->pure('edit'),
            );

            self::assertNull($loaded->pure('delete'));
            self::assertNull($handler->get('board.news', 'B')->pure('edit'));

            $request = Request::create(
                '/',
                'POST',
                [
                    'editUser' => [
                        'owner',
                    ],
                    'editExceptGroup' => 'suspended',
                    'writeMode' => 'inherit',
                    'writeRating' => 'guest',
                ],
            );

            $saved = $support->permissionRegister(
                $request,
                'board.news',
                ['edit', 'write'],
                'B',
            );

            self::assertSame(
                [
                    'user' => [
                        'owner',
                    ],
                    'exceptGroup' => [
                        'suspended',
                    ],
                ],
                $saved->pure('edit'),
            );

            self::assertNull($saved->pure('write'));

            Mockery::mock('alias:'.XeSite::class)
                ->shouldReceive('getCurrentSiteKey')
                ->andReturn('B');

            $saved = $support->permissionRegisterArray(
                ['editRating' => 'manager'],
                'board.news',
                'edit',
            );

            self::assertSame('B', $saved->site_key);
            self::assertSame(
                ['rating' => 'manager'],
                $handler->getManyWithNames(['board.news'])['board.news']->pure('edit'),
            );

            self::assertSame(
                [
                    'editors',
                    '0',
                ],
                $handler->get('board.news', 'A')->pure('edit')['group'],
            );
        } finally {
            Container::setInstance($previous);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->database = new SQLiteConnection(new PDO('sqlite::memory:'), config: ['name' => 'permissions']);
        $this->database
            ->statement(
                'CREATE TABLE permissions ('
                .'id INTEGER PRIMARY KEY, '
                .'site_key TEXT, '
                .'name TEXT, '
                .'grants TEXT, '
                .'created_at TEXT, '
                .'updated_at TEXT, '
                .'UNIQUE(site_key, name))',
            );

        $this->repository = new DatabaseRepository(new VirtualConnection(
            $this->database,
            Mockery::mock(ProxyManager::class),
        ));

        $this->database->table('permissions')->insert([
            [
                'site_key' => 'A',
                'name' => 'board',
                'grants' => '{"read":{"rating":"guest"},"write":{"rating":"user"}}',
            ],
            [
                'site_key' => 'A',
                'name' => 'board.news',
                'grants' => '{"write":{"rating":"manager"}}',
            ],
            [
                'site_key' => 'A',
                'name' => 'board.news.item',
                'grants' => '{"delete":{"rating":"super"}}',
            ],
            [
                'site_key' => 'B',
                'name' => 'board',
                'grants' => '{"read":{"rating":"user"}}',
            ],
            [
                'site_key' => 'B',
                'name' => 'board.news',
                'grants' => '{}',
            ],
        ]);
    }
}
