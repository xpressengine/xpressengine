<?php

/**
 * Class AccountSiteMigrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\Support\CoreMigrationTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Config\Repositories\CacheDecorator;
use Xpressengine\Config\Repositories\DatabaseRepository as ConfigRepository;
use Xpressengine\Migrations\ConfigMigration;
use Xpressengine\Migrations\SiteMigration;
use Xpressengine\Migrations\UserMigration;

/**
 * Class AccountSiteMigrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class AccountSiteMigrationTest extends CoreMigrationTestCase
{
    public static function partialTerms(): array
    {
        return [
            'sqlite existing optional requirement' => [
                'sqlite',
                true,
            ],
            'sqlite existing description' => [
                'sqlite',
                false,
            ],
            'mysql existing optional requirement' => [
                'mysql',
                true,
            ],
            'mysql existing description' => [
                'mysql',
                false,
            ],
        ];
    }

    public static function partialTimestamps(): array
    {
        return [
            'sqlite existing created_at' => [
                'sqlite',
                'created_at',
            ],
            'sqlite existing updated_at' => [
                'sqlite',
                'updated_at',
            ],
            'mysql existing created_at' => [
                'mysql',
                'created_at',
            ],
            'mysql existing updated_at' => [
                'mysql',
                'updated_at',
            ],
        ];
    }

    #[DataProvider('engines')]
    public function test_login_upgrade_resumes_with_reserved_ids(string $engine): void
    {
        $this->useEngine($engine);
        $this->legacyUsers(true, true, true);

        $rows = [
            [
                'id' => 'reserved',
                'email' => 'new@example.test',
                'login_id' => 'foo1',
            ],
            [
                'id' => 'first',
                'email' => 'first@example.test',
                'login_id' => 'foo',
            ],
            [
                'id' => 'second',
                'email' => 'second@example.test',
                'login_id' => 'foo',
            ],
            [
                'id' => 'pending',
                'email' => 'f.oo@example.test',
                'login_id' => null,
            ],
            [
                'id' => 'empty-email',
                'email' => null,
                'login_id' => '',
            ],
            [
                'id' => 'managed',
                'email' => 'changed@example.test',
                'login_id' => 'managed-by-owner',
            ],
        ];

        foreach ($rows as $row) {
            DB::table('user')->insert(
                $row + [
                    'display_name' => 'Same display',
                    'created_at' => '2000-01-01 00:00:00',
                ],
            );
        }

        $migration = new UserMigration;
        $migration->update();
        $usersAfterFirstUpdate = $this->rows(['user']);

        $migration->update();

        $this->assertSame($usersAfterFirstUpdate, $this->rows(['user']));
        $this->assertSame(
            'foo1',
            DB::table('user')->where('id', 'reserved')->value('login_id'),
        );
        $this->assertSame(
            'managed-by-owner',
            DB::table('user')->where('id', 'managed')->value('login_id'),
        );
        $this->assertSame('foo', DB::table('user')
            ->where('id', 'first')
            ->value('login_id'));
        $this->assertNotSame(
            'foo',
            DB::table('user')->where('id', 'second')->value('login_id'),
        );
        $this->assertLoginIdentifiersAreUsable();
        $this->assertTrue($migration->checkUpdated());
    }

    #[DataProvider('engines')]
    public function test_login_backfill_handles_nulls_and_duplicates(string $engine): void
    {
        $this->useEngine($engine);
        $this->legacyUsers(false, true, true);

        foreach ([
            'a' => 'f.oo@a.test',
            'b' => 'foo@b.test',
            'c' => null,
            'd' => null,
        ] as $id => $email) {
            DB::table('user')->insert([
                'id' => $id,
                'display_name' => 'Existing '.$id,
                'email' => $email,
                'created_at' => '2000-01-01 00:00:00',
            ]);
        }

        $migration = new UserMigration;
        $migration->update();

        $before = $this->rows(['user']);

        $migration->update();

        $this->assertSame($before, $this->rows(['user']));

        $this->assertSame(
            [
                'a',
                'b',
                'c',
                'd',
            ],
            DB::table('user')->orderBy('id')->pluck('id')->all(),
        );

        $this->assertSame(
            [null, null],
            DB::table('user')->whereIn('id', ['c', 'd'])->pluck('email')->all(),
        );
        $this->assertLoginIdentifiersAreUsable();

        $this->expectException(QueryException::class);

        DB::table('user')->insert([
            'id' => 'cannot-duplicate',
            'display_name' => 'Duplicate login',
            'login_id' => DB::table('user')
                ->where('id', 'a')
                ->value('login_id'),
        ]);
    }

    #[DataProvider('partialTerms')]
    public function test_repair_keeps_optional_terms_and_descriptions(
        string $engine,
        bool $hasRequirement,
    ): void {
        $this->useEngine($engine);
        $this->legacyUsers(true, $hasRequirement, ! $hasRequirement);

        DB::table('user_terms')->insert([
            'id' => 'owned',
            'site_key' => 'default',
        ]
            + ($hasRequirement ? ['is_require' => false] : ['description' => 'Owner description']));

        DB::table('user_terms')->insert([
            'id' => 'legacy',
            'site_key' => 'tenant',
        ]
            + ($hasRequirement ? ['is_require' => null] : ['description' => 'Legacy description']));

        $migration = new UserMigration;

        $migration->update();

        $before = $this->rows(['user_terms']);

        $migration->update();

        $this->assertSame($before, $this->rows(['user_terms']));
        $this->assertSame(
            $hasRequirement ? 0 : 1,
            (int) DB::table('user_terms')
                ->where('id', 'owned')
                ->value('is_require'),
        );
        $this->assertSame(
            1,
            (int) DB::table('user_terms')
                ->where('id', 'legacy')
                ->value('is_require'),
        );

        if (! $hasRequirement) {
            $this->assertSame(
                'Owner description',
                DB::table('user_terms')->where('id', 'owned')->value('description'),
            );
        }

        $this->assertSame(
            'tenant',
            DB::table('user_terms')->where('id', 'legacy')->value('site_key'),
        );
    }

    #[DataProvider('engines')]
    public function test_registration_upgrade_revokes_ambiguous_links_only(string $engine): void
    {
        $this->useEngine($engine);
        $this->legacyUsers(true, true, true);
        Schema::create('user_register_token', static function (Blueprint $table): void {
            $table->string('id', 36);
            $table->string('guard');
            $table->text('data');
            $table->timestamp('created_at')->nullable();
        });

        foreach (['alice' => 'shared', 'bob' => 'shared', 'carol' => 'valid'] as $owner => $id) {
            DB::table('user_register_token')->insert([
                'id' => $id,
                'guard' => 'register',
                'data' => serialize(['user_id' => $owner]),
            ]);
        }

        (new UserMigration)->update();

        self::assertTrue(Schema::hasIndex('user_register_token', ['id'], 'unique'));
        self::assertSame(['valid' => 'carol'], DB::table('user_register_token')->pluck('user_id', 'id')->all());
    }

    #[DataProvider('engines')]
    public function test_display_name_index_removal_preserves_users(string $engine): void
    {
        $this->useEngine($engine);
        $this->legacyUsers(true, true, true);

        Schema::table('user', static function (Blueprint $table): void {
            $table->unique('display_name', 'owner_display_name_unique');
        });

        DB::table('user')->insert([
            'id' => 'owner',
            'display_name' => 'Shared nickname',
            'login_id' => 'owner-login',
        ]);

        (new UserMigration)->update();

        DB::table('user')->insert([
            'id' => 'new-user',
            'display_name' => 'Shared nickname',
            'login_id' => 'different-login',
        ]);

        $this->assertSame(
            ['new-user', 'owner'],
            DB::table('user')->orderBy('id')->pluck('id')->all(),
        );
        $this->assertSame(
            'owner-login',
            DB::table('user')->where('id', 'owner')->value('login_id'),
        );
        $this->assertSame(
            2,
            DB::table('user')->where('display_name', 'Shared nickname')->count(),
        );
    }

    #[DataProvider('engines')]
    public function test_default_site_keeps_port_and_existing_host(string $engine): void
    {
        $this->useEngine($engine);
        $this->app['config']->set('app.url', 'https://[::1]:8443/subdirectory');

        $migration = new SiteMigration;
        $migration->install();
        $migration->installed(false);

        $this->assertSame('[::1]:8443', DB::table('site')->sole()->host);

        $this->app['config']->set('app.url', 'https://other.example:9443/changed');

        $migration->installed('default');
        $migration->installed(false);

        $this->assertSame('[::1]:8443', DB::table('site')->sole()->host);

        DB::table('site')->update([
            'created_at' => '2000-01-01 00:00:00',
            'updated_at' => '2000-01-01 00:00:00',
        ]);

        DB::table('site')->update(['host' => 'owned.example:8443']);

        $this->assertSame('2000-01-01 00:00:00', DB::table('site')->sole()->created_at);

        if ($engine === 'mysql') {
            $this->assertNotSame(
                '2000-01-01 00:00:00',
                DB::table('site')->sole()->updated_at,
            );
        } else {
            $this->assertSame('2000-01-01 00:00:00', DB::table('site')->sole()->updated_at);
        }
    }

    #[DataProvider('partialTimestamps')]
    public function test_timestamp_repair_fills_only_missing_values(
        string $engine,
        string $existing,
    ): void {
        $this->useEngine($engine);

        Schema::create('site', static function (Blueprint $table) use ($existing): void {
            $table->string('site_key')->primary();
            $table->string('host');
            $table->timestamp($existing)->nullable();
        });

        DB::table('site')->insert(
            [
                'site_key' => 'default',
                'host' => 'owned.example',
                $existing => '2000-01-01 00:00:00',
            ],
        );

        $migration = new SiteMigration;
        $migration->update();

        $before = $this->rows(['site']);

        $migration->update();

        $this->assertSame($before, $this->rows(['site']));
        $this->assertSame('2000-01-01 00:00:00', DB::table('site')->value($existing));
        $this->assertTrue(Schema::hasColumn('site', 'created_at'));
        $this->assertTrue(Schema::hasColumn('site', 'updated_at'));
        $this->assertTrue($migration->checkUpdated());
    }

    private function legacyUsers(bool $loginColumn, bool $requirement, bool $description): void
    {
        (new ConfigMigration)->install();
        (new UserMigration)->installed();

        $manager = new ConfigManager(
            new CacheDecorator(
                new ConfigRepository($this->connection),
                new CacheRepository(new ArrayStore),
            ),
        );

        $this->app->instance(ConfigManager::class, $manager);

        Schema::create('user', static function (Blueprint $table) use ($loginColumn): void {
            $table->string('id')->primary();
            $table->string('display_name');
            $table->string('email')->nullable();
            $table->timestamp('created_at')->nullable();

            if ($loginColumn) {
                $table->string('login_id')->nullable();
            }
        });

        Schema::create('user_terms', static function (Blueprint $table) use (
            $requirement,
            $description
        ): void {
            $table->string('id')->primary();
            $table->string('title')->default('Owned term');
            $table->string('site_key', 50)->default('default');

            if ($requirement) {
                $table->boolean('is_require')->nullable();
            }

            if ($description) {
                $table->string('description')->nullable();
            }
        });

        foreach (['user_group', 'user_term_agrees'] as $name) {
            Schema::create($name, static function (Blueprint $table): void {
                $table->string('id')->primary();
                $table->string('site_key', 50)->default('default');
            });
        }
    }

    private function assertLoginIdentifiersAreUsable(): void
    {
        $ids = DB::table('user')
            ->pluck('login_id')
            ->all();

        $this->assertSame(count($ids), count(array_unique($ids)));

        foreach ($ids as $id) {
            $this->assertIsString($id);
            $this->assertNotSame('', $id);
            $this->assertLessThanOrEqual(255, mb_strlen($id));
        }

        $this->assertFalse($this->column('user', 'login_id')['nullable']);

        $this->assertTrue(Schema::hasIndex('user', ['login_id'], 'unique'));
    }
}
