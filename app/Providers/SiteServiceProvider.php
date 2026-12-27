<?php

/**
 * Class SiteServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Http\RequestRebinding;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Site\SiteRepository;

/**
 * Class SiteServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SiteServiceProvider extends ServiceProvider
{
    /**
     * Service Provider Boot
     *
     * @return void
     */
    public function boot()
    {
        SiteRepository::setModel(Site::class);

        $sites = $this->app->make(SiteHandler::class);
        $request = $this->app->runningInConsole() ? null : $this->app->make('request');
        self::selectSite($sites, $request);

        if ($request !== null) {
            RequestRebinding::listen($this->app, static function ($app, Request $request): void {
                $sites = $app->make(SiteHandler::class);
                $sites->clearCurrentSite();
                self::selectSite($sites, $request);
            });
        }
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(
            SiteHandler::class,
            function ($app) {
                $proxyClass = $app[InterceptionHandler::class]->proxy(SiteHandler::class, 'XeSite');

                return new $proxyClass(new SiteRepository, $app[ConfigManager::class]);
            },
        );
        $this->app->alias(SiteHandler::class, 'xe.site');
    }

    private static function selectSite(SiteHandler $sites, ?Request $request): void
    {
        $site = null;

        if ($request !== null) {
            $authority = $request->getHttpHost();
            $hostname = $request->getHost();
            $basePath = $request->getBasePath();
            $hosts = [
                $authority.$basePath,
                $hostname.$basePath,
            ];

            if ($basePath !== '') {
                $hosts[] = $authority;
                $hosts[] = $hostname;
            }

            foreach (array_unique($hosts) as $host) {
                $site = $sites->findBy('host', $host);

                if ($site !== null) {
                    break;
                }
            }
        }

        $site ??= $sites->findBy('site_key', 'default');

        if ($site !== null) {
            $sites->setCurrentSite($site);
        } elseif ($request !== null) {
            throw new NotFoundHttpException('Site not found.');
        }
    }
}
