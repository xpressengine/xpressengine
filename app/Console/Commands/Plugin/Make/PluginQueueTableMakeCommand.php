<?php

/**
 * Class PluginQueueTableMakeCommand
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
 * Class PluginQueueTableMakeCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Description('Create a migration for the queue jobs database table')]
final class PluginQueueTableMakeCommand extends PluginMigrationTableCommand
{
    protected $name = 'plugin:make:queue-table';

    protected function migrationTableName()
    {
        return $this->laravel->make('config')->get('queue.connections.database.table', 'jobs');
    }

    protected function migrationStubFile()
    {
        return base_path(
            'vendor/laravel/framework/src/Illuminate/Queue/Console/stubs/jobs.stub',
        );
    }
}
