<?php

/**
 * Class WidgetboxMigrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RuntimeException;
use Tests\Support\CoreMigrationTestCase;
use Xpressengine\Migrations\PermissionMigration;
use Xpressengine\Migrations\WidgetboxMigration;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Permission\Repositories\DatabaseRepository as PermissionRepository;
use Xpressengine\Register\Container as Registry;
use Xpressengine\Widget\Actions\WidgetBoxAction;
use Xpressengine\Widget\Factories\WidgetBoxGrantFactory;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\Stores\WidgetBoxPermissionStore;
use Xpressengine\Widget\Stores\WidgetBoxPresenterStore;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class WidgetboxMigrationTest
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
final class WidgetboxMigrationTest extends CoreMigrationTestCase
{
    #[DataProvider('engines')]
    public function test_widgetbox_conflict_recovery(string $engine): void
    {
        $this->useEngine($engine);

        Schema::create('widgetbox', static function (Blueprint $table): void {
            $table->string('id');
            $table->string('site_key', 50)->nullable();
            $table->text('content');
        });

        DB::table('widgetbox')->insert([
            [
                'id' => 'shared',
                'site_key' => null,
                'content' => 'null-site content',
            ],
            [
                'id' => 'shared',
                'site_key' => 'default',
                'content' => 'default-site content',
            ],
        ]);

        $beforeConflict = $this->rows(['widgetbox']);
        $migration = new WidgetboxMigration;

        try {
            $migration->update();

            $this->fail(
                'Conflicting normalized keys must be reported before changing any schema or row.',
            );
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Duplicate widgetbox', $error->getMessage());
        }

        $this->assertSame($beforeConflict, $this->rows(['widgetbox']));

        $this->assertFalse(Schema::hasTable('widgetbox_history'));

        DB::table('widgetbox')
            ->whereNull('site_key')
            ->update(['id' => 'resolved']);

        $migration->update();
        $afterRecovery = $this->rows(['widgetbox']);

        $migration->update();

        $this->assertSame($afterRecovery, $this->rows(['widgetbox']));

        $contents = DB::table('widgetbox')
            ->orderBy('content')
            ->pluck('content')
            ->all();

        $this->assertSame(['default-site content', 'null-site content'], $contents);

        $this->assertSame(0, DB::table('widgetbox')->whereNull('site_key')->count());
        $this->assertTrue(Schema::hasIndex('widgetbox', ['site_key', 'id'], 'primary'));
        $this->assertTrue(Schema::hasIndex('widgetbox_history', ['site_key', 'widgetbox_id']));
        $this->assertTrue($migration->checkUpdated());
    }

    #[DataProvider('engines')]
    public function test_history_lookup_reuses_an_existing_site_first_index(string $engine): void
    {
        $this->useEngine($engine);
        $migration = new WidgetboxMigration;
        $migration->install();

        Schema::table('widgetbox_history', static function (Blueprint $table): void {
            $table->dropIndex('WIDGETBOX_INDEX');
            $table->index(['site_key', 'widgetbox_id', 'id'], 'legacy_history_lookup');
        });

        self::assertTrue($migration->checkUpdated());
        $migration->update();
        $migration->update();

        $lookups = array_filter(
            Schema::getIndexes('widgetbox_history'),
            static fn (array $index): bool => array_slice($index['columns'], 0, 2) === ['site_key', 'widgetbox_id'],
        );
        self::assertSame(['legacy_history_lookup'], array_column($lookups, 'name'));
        self::assertTrue(Schema::hasIndex('widgetbox', ['site_key', 'id'], 'primary'));
    }

    #[DataProvider('engines')]
    public function test_history_lookup_replaces_the_same_named_index_from_3_2_4(string $engine): void
    {
        $this->useEngine($engine);
        $migration = new WidgetboxMigration;
        $migration->install();

        Schema::table('widgetbox_history', static function (Blueprint $table): void {
            $table->dropIndex('WIDGETBOX_INDEX');
            $table->index(['widgetbox_id', 'site_key'], 'WIDGETBOX_INDEX');
        });

        self::assertFalse($migration->checkUpdated());
        $migration->update();
        $migration->update();

        self::assertTrue($migration->checkUpdated());
        self::assertTrue(Schema::hasIndex('widgetbox_history', ['site_key', 'widgetbox_id']));
        self::assertFalse(Schema::hasIndex('widgetbox_history', ['widgetbox_id', 'site_key']));
    }

    #[DataProvider('engines')]
    public function test_widgetbox_site_isolation_and_ownership(string $engine): void
    {
        $this->useEngine($engine);

        (new PermissionMigration)->install();

        $migration = new WidgetboxMigration;
        $migration->install();

        $permission = new PermissionHandler(
            new PermissionRepository($this->connection),
        );

        $handler = new WidgetBoxHandler(
            new WidgetBoxAction(
                new WidgetBoxPermissionStore(
                    $permission,
                    new WidgetBoxGrantFactory,
                ),
            ),
            new WidgetBoxPresenterStore(new Registry),
        );

        $this->app->instance(PermissionHandler::class, $permission);
        $this->app->instance(WidgetBoxHandler::class, $handler);

        foreach (['alpha', 'beta'] as $site) {
            $this->siteKey = $site;

            $migration->init($site);
        }

        $beta = WidgetBox::query()
            ->where('site_key', 'beta')
            ->where('id', 'dashboard')
            ->sole();

        $widgetIds = [];

        $content = $beta->content;

        array_walk_recursive($content, static function ($value, $key) use (&$widgetIds): void {
            if (
                $key === 'id'
                && is_string($value)
                && str_starts_with($value, 'widget/')
            ) {
                $widgetIds[] = $value;
            }
        });

        sort($widgetIds);

        $expected = array_map(
            static fn ($name) => 'widget/xpressengine@'.$name,
            [
                'welcomeMessage',
                'userInfo',
                'boardTrend',
                'storageSpace',
            ],
        );

        sort($expected);

        $this->assertSame($expected, $widgetIds);
        $this->assertSame(XEUIPresenter::class, $beta->getPresenter());

        $this->siteKey = 'alpha';

        $owned = WidgetBox::query()
            ->where('site_key', 'alpha')
            ->where('id', 'dashboard')
            ->sole();

        $handler->update(
            $owned,
            [
                'title' => 'Owned title',
                'content' => [],
            ],
        );

        $permission->register(
            'widgetbox.dashboard',
            (new Grant)->set(
                'edit',
                Grant::USER_TYPE,
                ['owner'],
            ),
            'alpha',
        );

        $before = $this->rows([
            'widgetbox',
            'widgetbox_history',
            'permissions',
        ]);

        $migration->init('alpha');

        $this->siteKey = 'beta';

        $migration->init('beta');

        $this->assertSame($before, $this->rows(array_keys($before)));
        $this->assertSame([], $owned->fresh()->content);
        $this->assertSame('Owned title', $owned->fresh()->title);

        $this->assertSame(
            ['owner'],
            $permission->get('widgetbox.dashboard', 'alpha')->pure('edit')['user'],
        );

        $this->assertSame(2, WidgetBox::query()->where('site_key', 'alpha')->count());
        $this->assertSame(2, WidgetBox::query()->where('site_key', 'beta')->count());
        $this->assertNotSame([], $beta->fresh()->content);
    }
}
