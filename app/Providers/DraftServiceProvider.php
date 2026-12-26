<?php

/**
 * Class DraftServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Draft\DraftHandler;
use Xpressengine\Draft\DraftRepository;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Keygen\Keygen;

/**
 * Class DraftServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DraftServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->singleton(
            DraftHandler::class,
            function (Application $app): DraftHandler {
                $proxyClass = $app->make(InterceptionHandler::class)->proxy(
                    targetClass: DraftHandler::class,
                    alias: 'XeDraft',
                );

                $draftRepository = new DraftRepository(
                    $app->make(DatabaseHandler::class)->connection(),
                    $app->make(Keygen::class),
                );

                return new $proxyClass($draftRepository, $app->make(AuthManager::class));
            },
        );

        $this->app->alias(DraftHandler::class, 'xe.draft');
    }
}
