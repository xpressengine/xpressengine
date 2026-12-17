<?php

/**
 * InstallServiceProvider.php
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class InstallServiceProvider extends ServiceProvider
{
    /**
     * 설치 전에는 암호화 서비스가 부팅되기 전에 임시 키를 설정한다.
     *
     * @return void
     */
    public function register()
    {
        $this->app['config']->set([
            'app.debug' => true,
            'app.key' => Str::random(32),
        ]);
    }

    /**
     * 설치 화면에 필요한 라우트와 CSRF 예외를 등록한다.
     *
     * @return void
     */
    public function boot()
    {
        Route::get('/', function () {
            return redirect()->route('install.index');
        });

        Route::prefix('install')
            ->middleware('safe')
            ->group(base_path('routes/install.php'));

        VerifyCsrfToken::setExcept('/install/post');
    }
}
