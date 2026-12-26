<?php

/**
 * Class PluginMigratorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Plugin;

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\TestCase;
use Xpressengine\Plugin\Migrations\PluginMigrator;

/**
 * Class PluginMigratorTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginMigratorTest extends TestCase
{
    public function test_rollback_preserves_order_and_other_plugins(): void
    {
        $capsule = new Manager();

        $capsule->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);

        $db = $capsule->getDatabaseManager();
        $capsule->getContainer()
            ->bind('db.schema', fn () => $db->getSchemaBuilder());

        $repository = new DatabaseMigrationRepository($db, 'migrations');
        $repository->createRepository();

        $files = new Filesystem();
        $migrator = new PluginMigrator($repository, $db, $files);

        $board = '2021_01_01_000001_create_boards';
        $post = '2021_01_01_000002_create_posts';
        $page = '2021_01_01_000003_create_pages';

        $pluginFiles = [
            $board,
            $post,
        ];

        $directory = sys_get_temp_dir().'/xe-migrations-'.bin2hex(random_bytes(8));
        $files->makeDirectory($directory);

        $previous = Facade::getFacadeApplication();

        try {
            Facade::setFacadeApplication($capsule->getContainer());

            foreach ([
                $board => 'boards',
                $post => 'posts',
                $page => 'pages',
            ] as $name => $table) {
                $db->statement("CREATE TABLE {$table} (title TEXT)");

                $repository->log($name, 1);

                $files->put(
                    "{$directory}/{$name}.php",
                    <<<PHP
<?php
return new class extends Illuminate\Database\Migrations\Migration {
    public function down()
    {
        Illuminate\Support\Facades\Schema::drop('{$table}');
    }
};
PHP,
                );
            }

            $db->table('pages')->insert(['title' => 'Home']);

            $pageBatch = $repository->getMigrationBatches()[$page];

            $expected = [
                "{$directory}/{$post}.php",
                "{$directory}/{$board}.php",
            ];

            // The latest migration belongs to page: --step=1 must not reach back to board.
            $this->assertSame([], $migrator->rollbackForPlugin(
                $directory,
                ['step' => 1],
                $pluginFiles,
            ));

            $this->assertSame($expected, $migrator->rollbackForPlugin(
                $directory,
                ['pretend' => true],
                $pluginFiles,
            ));

            $this->assertSame(
                [
                    $board,
                    $post,
                    $page,
                ],
                $repository->getRan(),
            );

            $schema = $db->getSchemaBuilder();

            $this->assertTrue($schema->hasTable('boards'));
            $this->assertTrue($schema->hasTable('posts'));

            $this->assertSame($expected, $migrator->rollbackForPlugin(
                $directory,
                [],
                $pluginFiles,
            ));
            $this->assertFalse($schema->hasTable('boards'));
            $this->assertFalse($schema->hasTable('posts'));
            $this->assertSame([], $migrator->resetForPlugin($directory, false, $pluginFiles));
            $this->assertSame([$page => $pageBatch], $repository->getMigrationBatches());
            $this->assertSame(['Home'], $db->table('pages')->pluck('title')->all());
        } finally {
            Facade::setFacadeApplication($previous);

            $files->deleteDirectory($directory);
        }
    }
}
