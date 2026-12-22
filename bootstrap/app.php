<?php

/**
 * app.php
 *
 * PHP version 7
 *
 * @category    Bootstrap
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */

use Xpressengine\Foundation\Application;
use Xpressengine\Http\Request;

/*
 * Define Xpressengine Version
 */
if (! defined('__XE_VERSION__')) {
    define('__XE_VERSION__', '3.1.3');
}

// 콘솔 부트스트래퍼가 Illuminate\Http\Request::create()로 만드는 요청도 XE 요청이어야 한다.
Request::setFactory(static function (
    $query,
    $request,
    $attributes,
    $cookies,
    $files,
    $server,
    $content,
) {
    return new Request(
        $query,
        $request,
        $attributes,
        $cookies,
        $files,
        $server,
        $content,
    );
});

// configure()는 기본 커널과 명령 탐색을 함께 등록한다. XE는 두 커널에서
// 설치 상태에 따라 공급자와 사이트별 플러그인 명령을 직접 등록한다.
$app = new Application(dirname(__DIR__));

$app->singleton(
    Illuminate\Contracts\Http\Kernel::class,
    App\Http\Kernel::class,
);

$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class,
);

$app->singleton(
    Illuminate\Contracts\Debug\ExceptionHandler::class,
    App\Exceptions\Handler::class,
);

return $app;
