<?php
/**
 * Kernel.php
 *
 * PHP version 7
 *
 * @category    Http
 * @package     App\Http
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */

namespace App\Http;

use App\Bootstrappers\LoadConfiguration;
use App\Http\Middleware\TrustProxies;
use App\ModeCheckTrait;
use App\ResetProvidersTrait;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use LogicException;
use Xpressengine\Foundation\Application;
use Xpressengine\Http\Request;

/**
 * Class Kernel
 *
 * @category    Http
 * @package     App\Http
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
class Kernel extends HttpKernel
{
    use ModeCheckTrait;
    use ResetProvidersTrait;

    /**
     * The bootstrap classes for the application.
     *
     * @var array
     */
    protected $bootstrappers = [
        \Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class,
        LoadConfiguration::class,
        \Illuminate\Foundation\Bootstrap\HandleExceptions::class,
        \Illuminate\Foundation\Bootstrap\RegisterFacades::class,
        \Illuminate\Foundation\Bootstrap\RegisterProviders::class,
        \Illuminate\Foundation\Bootstrap\BootProviders::class,
    ];

    /**
     * The application's global HTTP middleware stack.
     *
     * This middleware is run during every request to your application.
     *
     * @var array
     */
    protected $middleware = [
        \Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \App\Http\Middleware\ShareLocalizeSession::class,
            // \Illuminate\Session\Middleware\AuthenticateSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\HttpProtocol::class,
            \App\Http\Middleware\RequiredDF::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \App\Http\Middleware\LangPreprocessor::class,
            \App\Http\Middleware\Purifying::class,
            \App\Http\Middleware\FreezeSEO::class,
            \App\Http\Middleware\AsyncExpose::class,
        ],

        'api' => [
            'throttle:60,1',
            'bindings',
        ],

        'safe' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
        ]
    ];

    /**
     * The application's middleware aliases.
     *
     * This middleware may be assigned to group or used individually.
     *
     * @var array
     */
    protected $middlewareAliases = [
        'auth' => \Illuminate\Auth\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'throttle' => \App\Http\Middleware\XeThrottleRequests::class,
        'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'settings' => \Xpressengine\Settings\SettingsMiddleware::class,
        'access' => \Xpressengine\Routing\AccessMiddleware::class,
    ];

    /**
     * @param \Illuminate\Http\Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle($request)
    {
        // Laravel 7's createFromBase() bypasses the Symfony request factory.
        if (!$request instanceof Request) {
            $request = Request::createFromBase($request);
        }

        return parent::handle($request);
    }

    /**
     * Bootstrap the application for HTTP requests.
     *
     * @return void
     */
    public function bootstrap()
    {
        if (!$this->app instanceof Application) {
            throw new LogicException('The HTTP kernel requires an Xpressengine application.');
        }

        // 전역 미들웨어보다 먼저 URL을 생성하는 서비스가 있다.
        $configureProxies = static function (Application $app) {
            $app->make(TrustProxies::class)->configure($app['request']);
        };

        if ($this->app->hasBeenBootstrapped()) {
            $configureProxies($this->app);

            return;
        }

        $this->app->afterBootstrapping(LoadConfiguration::class, $configureProxies);

        // 점검 중에는 설치 화면도 열지 않고, 설치 전에는 안전 모드를 열지 않는다.
        if ($this->isMaintenanceMode()) {
            $this->resetForMaintenanceMode();
        } elseif (!$this->isInstalled()) {
            $this->resetForInstall();
        } else {
            $this->checkSafeMode();
        }

        parent::bootstrap();
    }

    /**
     * Is installed
     *
     * @return bool
     */
    protected function isInstalled()
    {
        return file_exists($this->app->getInstalledPath());
    }

    /**
     * Reset for install
     *
     * @return void
     */
    protected function resetForInstall()
    {
        $this->resetProviders([
            \App\Providers\InstallServiceProvider::class
        ]);
    }

    /**
     * is maintenance mode
     *
     * @return bool
     */
    protected function isMaintenanceMode()
    {
        // Laravel's maintenance driver is not bound until providers are registered.
        return file_exists($this->app->storagePath('framework/down'));
    }

    /**
     * Reset for maintenance mode
     *
     * @return void
     */
    protected function resetForMaintenanceMode()
    {
        $this->resetProviders();
    }
}
