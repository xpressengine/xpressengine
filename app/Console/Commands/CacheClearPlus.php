<?php

/**
 * CacheClearPlus.php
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

use Illuminate\Cache\Console\ClearCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputOption;
use Xpressengine\Interception\InterceptionHandler;

/**
 * Class CacheClearPlus
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
#[AsCommand(name: 'cache:clear')]
class CacheClearPlus extends ClearCommand
{
    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Flush the application cache and XE cache';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->laravel['events']->dispatch('cache:clearing', [
            $this->argument('store'),
            $this->tags(),
        ]);

        $cleared = $this->cache()->flush();

        $this->flushFacades();

        if (! $cleared || ! $this->flushXeCaches()) {
            $this->error('Failed to clear cache. Make sure you have the appropriate permissions.');

            return self::FAILURE;
        }

        $this->laravel['events']->dispatch('cache:cleared', [
            $this->argument('store'),
            $this->tags(),
        ]);

        if (function_exists('opcache_reset')) {
            opcache_reset();
        }

        clearstatcache();

        $this->info('Cache cleared successfully. XE cache has also been cleared.');

        return self::SUCCESS;
    }

    /**
     * Flush the additional XE stores and interception proxies.
     *
     * @return bool
     */
    protected function flushXeCaches()
    {
        /**
         * default flush stores
         */
        $stores = [
            'file',
            'schema',
        ];

        $storeName = $this->argument('store');

        if ($storeName !== null) {
            $stores = array_intersect($stores, explode(',', $storeName));
        }

        foreach ($stores as $storeName) {
            $this->laravel['events']->dispatch('cache:clearing', [
                $storeName,
                $this->tags(),
            ]);

            if (! $this->cache->store($storeName)->flush()) {
                return false;
            }

            $this->laravel['events']->dispatch('cache:cleared', [
                $storeName,
                $this->tags(),
            ]);
        }

        if (! $this->option('except-proxy')) {
            /** flush interception proxy store */
            app(InterceptionHandler::class)->clearProxies();
        }

        return true;
    }

    /**
     * Get the console command options.
     *
     * @return array
     */
    protected function getOptions()
    {
        return array_merge(parent::getOptions(), [
            [
                'except-proxy',
                null,
                InputOption::VALUE_NONE,
                'The interception proxy is except.',
            ],
        ]);
    }
}
