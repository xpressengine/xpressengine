<?php

/**
 * Class InstallServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Class InstallServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InstallServiceProvider extends ServiceProvider
{
    private const string INSTALL_PREFIX = 'install';

    private const string INSTALL_ROUTES_PATH = 'routes/install.php';

    private const string INSTALL_POST_PATH = '/install/post';

    private const string INSTALL_TEST_DB_PATH = '/install/test-db';

    public function register(): void
    {
        // Laravel 13 may resolve encryption before providers finish booting.
        $this->configureInstallEnvironment();
    }

    public function boot(): void
    {
        $this->registerInstallRoutes();

        VerifyCsrfToken::setExcept(path: self::INSTALL_POST_PATH);
        VerifyCsrfToken::setExcept(path: self::INSTALL_TEST_DB_PATH);
    }

    private function registerInstallRoutes(): void
    {
        Route::get('/', function () {
            return redirect()->route('install.index');
        });

        Route::prefix(self::INSTALL_PREFIX)
            ->middleware('safe')
            ->group(base_path(path: self::INSTALL_ROUTES_PATH));
    }

    private function configureInstallEnvironment(): void
    {
        $this->app->make('config')->set([
            'app.debug' => false,
            'app.key' => Str::random(32),
        ]);
    }
}
