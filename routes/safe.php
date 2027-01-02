<?php

/**
 * This file defines safe.php.
 *
 * @category    Routes
 * @package     Routes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

use App\Http\Controllers\SafeModeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [
    'as' => '__safe_mode.index',
    'uses' => SafeModeController::class.'@auth',
]);
Route::get('auth', [
    'as' => '__safe_mode.auth',
    'uses' => SafeModeController::class.'@auth',
]);
Route::post('login', [
    'as' => '__safe_mode.login',
    'uses' => SafeModeController::class.'@login',
]);
Route::post('logout', [
    'as' => '__safe_mode.logout',
    'uses' => SafeModeController::class.'@logout',
]);
Route::get('dashboard', [
    'as' => '__safe_mode.dashboard',
    'uses' => SafeModeController::class.'@dashboard',
]);
Route::post(
    'do/cache-clear',
    [
        'as' => '__safe_mode.do.cache-clear',
        'uses' => SafeModeController::class.'@doCacheClear',
    ],
);
Route::post('do/log-clear', [
    'as' => '__safe_mode.do.log-clear',
    'uses' => SafeModeController::class.'@doLogClear',
]);
Route::post(
    'do/plugin-off',
    [
        'as' => '__safe_mode.do.plugin-off',
        'uses' => SafeModeController::class.'@doPluginOff',
    ],
);
Route::post('do/plugin-on', [
    'as' => '__safe_mode.do.plugin-on',
    'uses' => SafeModeController::class.'@doPluginOn',
]);
