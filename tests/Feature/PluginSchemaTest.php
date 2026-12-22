<?php

/**
 * Class PluginSchemaTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Database\SQLiteConnection;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Random\RandomException;
use Tests\TestCase;
use Xpressengine\Foundation\Application;

/**
 * Class PluginSchemaTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginSchemaTest extends TestCase
{
    /**
     * @throws RandomException
     */
    public function testPluginMigrationOnlyLoadsAnExplicitSchema(): void
    {
        $files = new Filesystem;
        $directory = sys_get_temp_dir().'/xe-plugin-schema-'.bin2hex(random_bytes(8));
        /** @var Application $app */
        $app = $this->app;
        $previous = $app->databasePath();
        $previousPlugins = $app->make('path.plugins');
        $pluginRoot = $directory.'/plugins/board';
        $default = DB::getDefaultConnection();
        config([
            'database.connections.plugin_schema' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
            ],
        ]);
        /** @var SQLiteConnection $db */
        $db = DB::connection('plugin_schema');
        $db->statement('create table existing_data (id integer)');
        $db->table('existing_data')->insert(['id' => 1]);

        $options = [
            'plugin' => 'board',
            '--database' => 'plugin_schema',
            '--force' => true,
            '--realpath' => true,
            '--path' => [$pluginRoot.'/migrations'],
        ];

        try {
            $app->useDatabasePath($directory);
            $app->instance('path.plugins', $directory.'/plugins');
            $files->ensureDirectoryExists($directory.'/schema');
            $files->ensureDirectoryExists($pluginRoot.'/migrations');
            $schema = $directory.'/schema/plugin_schema-schema.sql';
            $files->put($schema, 'insert into existing_data values (2);');

            $this->assertSame(0, Artisan::call('plugin:migrate', $options + ['--pretend' => true]));
            $this->assertFalse($db->getSchemaBuilder()->hasTable('migrations'));

            // 이력 테이블이 없거나 마지막 이력을 롤백해 비어 있어도 기존 DB는 유지한다.
            for ($attempt = 0; $attempt < 2; ++$attempt) {
                $this->assertSame(0, Artisan::call('plugin:migrate', $options));
                $this->assertSame([1], $db->table('existing_data')->pluck('id')->all());
                $this->assertTrue($db->getSchemaBuilder()->hasTable('migrations'));
                $this->assertSame($default, DB::getDefaultConnection());
            }

            $ddl = $db->table('sqlite_master')->where('name', 'migrations')->value('sql');
            $files->append($schema, $ddl.';');
            $explicit = $options + ['--schema-path' => $schema];

            $this->assertSame(0, Artisan::call('plugin:migrate', $explicit + ['--pretend' => true]));
            $this->assertSame([1], $db->table('existing_data')->pluck('id')->all());
            $this->assertSame(0, Artisan::call('plugin:migrate', $explicit));
            $this->assertSame([
                1,
                2,
            ], $db->table('existing_data')->pluck('id')->all());
            $this->assertSame($default, DB::getDefaultConnection());
        } finally {
            DB::purge('plugin_schema');
            $app->useDatabasePath($previous);
            $app->instance('path.plugins', $previousPlugins);
            $files->deleteDirectory($directory);
        }
    }
}
