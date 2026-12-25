<?php

/**
 * This file defines install.php.
 *
 * @category    Routes
 * @package     Routes
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

use App\Http\Controllers\InstallController;
use Illuminate\Support\Facades\Route;

Route::get('/', [
    'as' => 'install.index',
    'uses' => InstallController::class.'@index',
]);
Route::post('post', [
    'as' => 'install.post',
    'uses' => InstallController::class.'@install',
]);
Route::post('test-db', [
    'as' => 'install.testDb',
    'uses' => InstallController::class.'@testDb',
]);

Route::get('check', [
    'as' => 'install.check',
    'uses' => InstallController::class.'@check',
]);
