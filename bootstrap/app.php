<?php

/**
 * app.php
 *
 * PHP version 7
 *
 * @category    Bootstrap
 * @package     Bootstrap
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

use App\Console\Kernel as AppConsoleKernel;
use App\Exceptions\Handler;
use App\Http\Kernel;
use App\Http\Middleware\AsyncExpose;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\HttpProtocol;
use App\Http\Middleware\LangPreprocessor;
use App\Http\Middleware\Purifying;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\RequiredDF;
use App\Http\Middleware\RedirectLocale;
use App\Http\Middleware\ShareLocalizeSession;
use App\Http\Middleware\TrimStrings;
use App\Http\Middleware\VerifyCsrfToken;
use App\Http\Middleware\XeThrottleRequests;
use App\Queue\FailedJobProvider;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Auth\Middleware\AuthenticateWithBasicAuth;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Configuration\ApplicationBuilder;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Foundation\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Foundation\Application;
use Xpressengine\Foundation\CoreUpdateRecovery;
use Xpressengine\Foundation\Operator;
use Xpressengine\Http\Request;
use Xpressengine\Routing\Middlewares\AccessMiddleware;
use Xpressengine\Seo\Middlewares\FreezeSeo;
use Xpressengine\Settings\SettingsMiddleware;
use Xpressengine\Support\Exceptions\HttpXpressengineException;

/*
 * Define Xpressengine Version
 */
if (! defined('__XE_VERSION__')) {
    define('__XE_VERSION__', '3.2.6');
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

// XE owns command discovery and route loading; use the source configuration graph
// without configure() implicitly installing a second command/routing lifecycle.
$app = (new ApplicationBuilder(new Application(dirname(__DIR__))))
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontReport([
            HttpException::class,
            HttpXpressengineException::class,
            ModelNotFoundException::class,
        ]);
    })
    ->withMiddleware(function (Middleware $middleware) {
        // Trusted proxies are configured after LoadConfiguration, before providers
        // resolve site hosts and URLs; do not process them a second time here.
        $middleware->use([
            InvokeDeferredCallbacks::class,
            HandleCors::class,
            PreventRequestsDuringMaintenance::class,
            ValidatePostSize::class,
            TrimStrings::class,
            ConvertEmptyStringsToNull::class,
        ]);

        $middleware->group('web', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareLocalizeSession::class,
            RedirectLocale::class,
            ShareErrorsFromSession::class,
            SubstituteBindings::class,
            HttpProtocol::class,
            RequiredDF::class,
            VerifyCsrfToken::class,
            LangPreprocessor::class,
            Purifying::class,
            'xe.seo.freeze:manage',
            AsyncExpose::class,
        ]);

        $middleware->group('api', [
            'throttle:60,1',
            'bindings',
        ]);

        $middleware->group('safe', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            SubstituteBindings::class,
            VerifyCsrfToken::class,
        ]);

        $middleware->alias([
            'auth' => Authenticate::class,
            'auth.basic' => AuthenticateWithBasicAuth::class,
            'bindings' => SubstituteBindings::class,
            'can' => Authorize::class,
            'guest' => RedirectIfAuthenticated::class,
            'throttle' => XeThrottleRequests::class,
            'signed' => ValidateSignature::class,
            'verified' => EnsureEmailIsVerified::class,
            'settings' => SettingsMiddleware::class,
            'access' => AccessMiddleware::class,
            'xe.seo.freeze' => FreezeSeo::class,
        ]);
    })
    ->create();

$app->singleton(
    HttpKernel::class,
    Kernel::class,
);

$app->singleton(
    ConsoleKernel::class,
    AppConsoleKernel::class,
);

$app->singleton(
    ExceptionHandler::class,
    Handler::class,
);

// Framework-only console boots also need access to failures from numeric-ID queues.
$app->extend('queue.failer', static function ($provider, Application $app) {
    if (! $provider instanceof Illuminate\Queue\Failed\DatabaseUuidFailedJobProvider) {
        return $provider;
    }

    $config = $app->make('config')->get('queue.failed');

    return new FailedJobProvider(
        $app->make('db'),
        $config['database'],
        $config['table'],
    );
});

// 서비스 프로바이더 없이 부팅하는 xe:doctor도 같은 작업 상태를 조회한다.
$app->singleton(
    Operator::class,
    static fn (Application $app) => new Operator(
        $app->storagePath('app/operations.json'),
        new CoreUpdateRecovery($app->basePath(), $app->storagePath('app')),
    ),
);

return $app;
