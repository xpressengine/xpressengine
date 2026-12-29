<?php

/**
 * Class Kernel
 *
 * @category    Http
 * @package     App\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http;

use App\Bootstrappers\LoadConfiguration;
use App\Http\Middleware\TrustProxies;
use App\ModeCheckTrait;
use App\Providers\InstallServiceProvider;
use App\ResetProvidersTrait;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Foundation\Bootstrap\BootProviders;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Foundation\Bootstrap\RegisterFacades;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Http\Request as HttpRequest;
use LogicException;
use Symfony\Component\HttpFoundation\Response;
use Xpressengine\Foundation\Application;
use Xpressengine\Http\Request;

/**
 * Class Kernel
 *
 * @category    Http
 * @package     App\Http
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Kernel extends HttpKernel
{
    use ModeCheckTrait;
    use ResetProvidersTrait;

    /**
     * The bootstrap classes for the application.
     *
     * @var array<string>
     */
    protected $bootstrappers = [
        LoadEnvironmentVariables::class,
        LoadConfiguration::class,
        HandleExceptions::class,
        RegisterFacades::class,
        RegisterProviders::class,
        BootProviders::class,
    ];

    /**
     * @param HttpRequest $request
     *
     * @return Response
     */
    public function handle($request)
    {
        // createFromBase() bypasses the Symfony request factory.
        if (! $request instanceof Request) {
            $request = Request::createFromBase($request);
        }

        return parent::handle($request);
    }

    /**
     * Bootstrap the application for HTTP requests.
     *
     * @throws BindingResolutionException
     * @throws LogicException
     */
    public function bootstrap(): void
    {
        $app = $this->xeApplication();

        // 전역 미들웨어보다 먼저 URL을 생성하는 서비스가 있다.
        $configureProxies = static function (Application $app) {
            $app->make(TrustProxies::class)->configure($app['request']);
        };

        if ($app->hasBeenBootstrapped()) {
            $configureProxies($app);

            return;
        }

        $app->afterBootstrapping(LoadConfiguration::class, $configureProxies);

        // 점검 중에는 설치 화면도 열지 않고, 설치 전에는 안전 모드를 열지 않는다.
        if ($this->isMaintenanceMode()) {
            $this->resetForMaintenanceMode();
        } elseif (! $this->isInstalled()) {
            $this->resetForInstall();
        } else {
            $this->checkSafeMode();
        }

        parent::bootstrap();
    }

    /**
     * Is installed
     *
     * @throws LogicException
     */
    private function isInstalled(): bool
    {
        return file_exists($this->xeApplication()->getInstalledPath());
    }

    /**
     * Reset for install
     */
    private function resetForInstall(): void
    {
        $this->resetProviders([
            InstallServiceProvider::class,
        ]);
    }

    /**
     * is maintenance mode
     *
     * @throws LogicException
     */
    private function isMaintenanceMode(): bool
    {
        // Laravel's maintenance driver is not bound until providers are registered.
        return file_exists($this->xeApplication()->storagePath('framework/down'));
    }

    /**
     * Reset for maintenance mode
     */
    private function resetForMaintenanceMode(): void
    {
        $this->resetProviders();
    }

    /**
     * @throws LogicException
     */
    private function xeApplication(): Application
    {
        if (! $this->app instanceof Application) {
            throw new LogicException(
                message: 'XE Kernel requires an Xpressengine application instance.',
            );
        }

        return $this->app;
    }
}
