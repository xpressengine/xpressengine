<?php

use Illuminate\Contracts\Http\Kernel;
use Xpressengine\Http\Request;

/**
 * Laravel - A PHP Framework For Web Artisans
 *
 * @category    Xpressengine
 * @package     Laravel
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @author Taylor Otwell <taylor@laravel.com>
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */
define('LARAVEL_START', microtime(true));

/*
|--------------------------------------------------------------------------
| Register The Auto Loader
|--------------------------------------------------------------------------
|
| Composer provides a convenient, automatically generated class loader for
| our application. We just need to utilize it! We'll simply require it
| into the script here so that we don't have to worry about manual
| loading any of our classes later on. It feels great to relax.
|
*/

// 코어 업데이트 중 vendor 교체가 중단되면 Composer 자동 로더를 불러오기 전에 기존 vendor 복구를 시도한다.
if (! is_dir(__DIR__.'/vendor') && is_dir(__DIR__.'/vendor-old')) {
    require __DIR__.'/bootstrap/recover-vendor.php';
}

require __DIR__.'/vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Turn On The Lights
|--------------------------------------------------------------------------
|
| We need to illuminate PHP development, so let us turn on the lights.
| This bootstraps the framework and gets it ready for use, then it
| will load up this application so that we can run it and send
| the responses back to the browser and delight our users.
|
*/

$app = require_once __DIR__.'/bootstrap/app.php';

// Forwarded headers are evaluated only after loading the trusted proxy configuration.
if (($_ENV['HTTPS'] ?? null) === 'on') {
    $_SERVER['HTTPS'] = 'on';
}

/*
|--------------------------------------------------------------------------
| Run The Application
|--------------------------------------------------------------------------
|
| Once we have the application, we can handle the incoming request
| through the kernel, and send the associated response back to
| the client's browser allowing them to enjoy the creative
| and wonderful application we have prepared for them.
|
*/
$kernel = $app->make(Kernel::class);

$response = $kernel->handle(
    $request = Request::capture(),
);

$response->send();

$kernel->terminate($request, $response);
