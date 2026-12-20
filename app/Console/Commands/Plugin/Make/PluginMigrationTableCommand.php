<?php

/**
 * Class PluginMigrationTableCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands\Plugin\Make;

use App\Console\Commands\Plugin\Make\Concerns\ResolvesPluginTarget;
use Illuminate\Console\MigrationGeneratorCommand;

/**
 * Class PluginMigrationTableCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Plugin\Make
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class PluginMigrationTableCommand extends MigrationGeneratorCommand
{
    use ResolvesPluginTarget;

    protected function createBaseMigration($table)
    {
        $migrationDirectory = $this->pluginMakeContext->migrationPath(
            $this->resolvePluginEntity(),
        );

        return $this->laravel['migration.creator']->create(
            'create_'.$table.'_table',
            $migrationDirectory,
        );
    }

    protected function migrationExists($table)
    {
        $migrationDirectory = $this->pluginMakeContext->migrationPath(
            $this->resolvePluginEntity(),
        );

        $migrationPattern = sprintf(
            '%s/*_*_*_*_create_%s_table.php',
            $migrationDirectory,
            $table,
        );

        $matchedMigrations = $this->files->glob(
            $migrationPattern,
        );

        return filled($matchedMigrations);
    }
}
