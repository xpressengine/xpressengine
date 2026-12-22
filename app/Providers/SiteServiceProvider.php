<?php
/**
 * SiteServiceProvider.php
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

use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Http\Request;
use Xpressengine\Site\Site;
use Xpressengine\Site\SiteHandler;
use Xpressengine\Site\SiteRepository;

/**
 * Class SiteServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class SiteServiceProvider extends ServiceProvider
{
    /**
     * Service Provider Boot
     *
     * @return void
     */
    public function boot()
    {
        SiteRepository::setModel(Site::class);

        $sites = $this->app->make('xe.site');
        $console = $this->app->runningInConsole();
        $site = null;
        if (! $console) {
            /** @var Request $request */
            $request = $this->app->make('request');
            $site = $sites->findBy('host', $request->getHttpHost().$request->getBasePath());
        }

        $site ??= $sites->findBy('site_key', 'default');
        if ($site !== null) {
            $sites->setCurrentSite($site);
        } elseif (! $console) {
            throw new NotFoundHttpException('Site not found.');
        }
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(SiteHandler::class, function ($app) {
            $proxyClass = $app['xe.interception']->proxy(SiteHandler::class, 'XeSite');
            return new $proxyClass(new SiteRepository(), $app['xe.config']);
        });
        $this->app->alias(SiteHandler::class, 'xe.site');
    }
}
