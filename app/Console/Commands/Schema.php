<?php

/**
 * Schema.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Console\Input\InputOption;
use Xpressengine\Database\DatabaseHandler;

/**
 * Class Schema
 *
 * ## 명령어 사용
 * ```
 * php artisan db:schema-cache --tables=tableName1,tableName2...
 * ```
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class Schema extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'db:schema-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cache database table schema';

    /**
     * @var DatabaseHandler
     */
    protected $databaseHandler;

    /**
     * Create a new command instance.
     *
     * @param DatabaseHandler $databaseHandler database handler
     */
    public function __construct(DatabaseHandler $databaseHandler)
    {
        parent::__construct();

        $this->databaseHandler = $databaseHandler;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $tables = array_filter(explode(',', (string) $this->option('tables')), 'strlen');

        if (! $tables) {
            $this->error('Cannot find table name.');

            return self::FAILURE;
        }

        // 기본 연결부터 확인하고 이미 사용 중인 다른 연결도 조회한다.
        $connections = [$this->databaseHandler->getDefaultConnection() => null]
            + $this->databaseHandler->getConnections();

        $cacheNames = [];

        foreach ($connections as $name => $connection) {
            $connector = $this->databaseHandler->connection($name);

            foreach ($tables as $table) {
                if (! isset($cacheNames[$table]) && $connector->setSchemaCache($table, true)) {
                    $cacheNames[$table] = $table;
                }
            }
        }

        if (! $cacheNames) {
            $this->error('Cannot find table name. Please check database table name');

            return self::FAILURE;
        }

        $this->info(implode(',', $cacheNames).' database tables cached.');

        return self::SUCCESS;
    }

    /**
     * Get the console command options.
     *
     * @return array
     */
    protected function getOptions()
    {
        return [
            [
                'tables',
                null,
                InputOption::VALUE_OPTIONAL,
                'Destination table name. Separated by a comma(,) you can specify multiple names.',
            ],
        ];
    }
}
