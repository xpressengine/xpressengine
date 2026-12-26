<?php

/**
 * Class PluginCacheTableMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Plugin\Make;

use Illuminate\Console\Attributes\Description;
use Illuminate\Container\Attributes\Give;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Migrations\MigrationCreator;
use Illuminate\Filesystem\Filesystem;

/**
 * Class PluginCacheTableMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Description('Create a migration for the cache database table')]
final class PluginCacheTableMakeCommand extends PluginMigrationTableCommand
{
    protected $name = 'plugin:make:cache-table';

    public function __construct(
        Filesystem $files,
        PluginMakeContext $pluginMakeContext,
        #[Give('migration.creator')]
        MigrationCreator $migrationCreator,
        private readonly Config $config,
    ) {
        parent::__construct($files, $pluginMakeContext, $migrationCreator);
    }

    protected function migrationTableName()
    {
        return $this->config->get('cache.stores.database.table', 'cache');
    }

    protected function migrationStubFile()
    {
        return base_path(
            'vendor/laravel/framework/src/Illuminate/Cache/Console/stubs/cache.stub',
        );
    }
}
