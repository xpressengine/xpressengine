<?php

/**
 * Class PluginQueueFailedTableMakeCommand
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

/**
 * Class PluginQueueFailedTableMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Description('Create a migration for the failed queue jobs database table')]
final class PluginQueueFailedTableMakeCommand extends PluginMigrationTableCommand
{
    protected $name = 'plugin:make:queue-failed-table';

    protected function migrationTableName()
    {
        return $this->laravel['config']['queue.failed.table'] ?? 'failed_jobs';
    }

    protected function migrationStubFile()
    {
        return base_path(
            'vendor/laravel/framework/src/Illuminate/Queue/Console/stubs/failed_jobs.stub',
        );
    }
}
