<?php

/**
 * DraftServiceProvider.php
 *
 * PHP version 7
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Providers;

use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Draft\DraftHandler;
use Xpressengine\Draft\DraftRepository;
use Xpressengine\Interception\InterceptionHandler;

/**
 * Class DraftServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class DraftServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(DraftHandler::class, function ($app) {
            return $this->createDraftHandler($app);
        });

        $this->app->alias(DraftHandler::class, 'xe.draft');
    }

    private function createDraftHandler(Application $app): DraftHandler
    {
        $proxyClass = $app[InterceptionHandler::class]->proxy(DraftHandler::class, 'XeDraft');
        $repository = new DraftRepository($app[DatabaseHandler::class]->connection(), $app['xe.keygen']);

        return new $proxyClass($repository, $app[AuthManager::class]);
    }
}
