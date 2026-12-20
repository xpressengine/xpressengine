<?php

/**
 * Class PluginMigrator
 *
 * @category    Commands
 * @package     Xpressengine\Plugin\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @author XE Contributor - darron1217 <darron1217@gmail.com>
 * @author darron1217 (developers) <darron1217@gmail.com>
 */

namespace Xpressengine\Plugin\Migrations;

use Illuminate\Console\View\Components\Info;
use Illuminate\Database\Migrations\Migrator;

/**
 * Class PluginMigrator
 *
 * @category    Commands
 * @package     Xpressengine\Plugin\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class PluginMigrator extends Migrator
{
    /**
     * Restore the connection even if a migration or seeder throws.
     */
    public function usingConnection($name, callable $callback)
    {
        $previous = $this->resolver->getDefaultConnection();

        try {
            $this->setConnection($name);

            return $callback();
        } finally {
            $this->setConnection($previous);
        }
    }

    /**
     * Without a repository every migration is pending in the first batch.
     * Preview them without creating or querying the migrations table.
     */
    public function pretendWithoutRepository(array $paths): void
    {
        $files = $this->getMigrationFiles($paths);
        $this->requireFiles($files);

        foreach ($files as $file) {
            $this->runUp($file, 1, true);
        }
    }

    /**
     * Rollback for Plugin
     *
     * @param array|string $paths
     * @param array $options
     * @param array $fileList
     * @return array
     */
    public function rollbackForPlugin($paths = [], array $options = [], array $fileList = [])
    {
        $migrations = $this->getMigrationsForRollback($options);

        // Keep Laravel's repository rows intact for rollbackMigrations.
        $migrations = collect($migrations)->whereInStrict('migration', $fileList)->all();

        if (blank($migrations)) {
            $this->write(Info::class, 'Nothing to rollback.');

            return [];
        }

        return $this->rollbackMigrations($migrations, $paths, $options);
    }

    /**
     * Reset for Plugin
     *
     * @param array|string $paths
     * @param bool $pretend
     * @param array $fileList
     * @return array
     */
    public function resetForPlugin($paths = [], bool $pretend = false, array $fileList = [])
    {
        $migrations = array_reverse($this->repository->getRan());

        // 플러그인 폴더에 있는 마이그레이션 파일만 찾음
        $migrations = collect($migrations)->intersect($fileList)->all();

        if (blank($migrations)) {
            $this->write(Info::class, 'Nothing to rollback.');

            return [];
        }

        return $this->resetMigrations($migrations, (array) $paths, $pretend);
    }
}
