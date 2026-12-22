<?php

/**
 * Class SafeModeServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Class SafeModeServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SafeModeServiceProvider extends ServiceProvider
{
    private const string SAFE_ROUTES_PATH = 'routes/safe.php';

    /**
     * Service Provider Boot
     *
     * @return void
     */
    public function boot(): void
    {
        $safeModePrefix = config('xe.routing.safeModePrefix');

        Route::prefix($safeModePrefix)
            ->middleware('safe')
            ->group(base_path(path: self::SAFE_ROUTES_PATH));
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register(): void
    {

    }
}
