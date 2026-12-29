<?php

/**
 * Class PluginQueueBatchesTableMakeCommand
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
 * Class PluginQueueBatchesTableMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Description('Create a migration for the batches database table')]
final class PluginQueueBatchesTableMakeCommand extends PluginMigrationTableCommand
{
    protected $name = 'plugin:make:queue-batches-table';

    protected function migrationTableName()
    {
        return $this->laravel->make('config')->get('queue.batching.table', 'job_batches');
    }

    protected function migrationStubFile()
    {
        return base_path(
            'vendor/laravel/framework/src/Illuminate/Queue/Console/stubs/batches.stub',
        );
    }
}
