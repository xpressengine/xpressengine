<?php

/**
 * SeoServiceProvider.php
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

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Media\MediaManager;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Seo\Importers\AbstractImporter;
use Xpressengine\Seo\Importers\BasicImporter;
use Xpressengine\Seo\Importers\OpenGraphImporter;
use Xpressengine\Seo\Importers\TwitterCardImporter;
use Xpressengine\Seo\SeoHandler;
use Xpressengine\Seo\Setting;
use Xpressengine\Storage\Storage;
use Xpressengine\Translation\Translator;

/**
 * Class SeoServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class SeoServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application events.
     *
     * @return void
     */
    public function boot()
    {
        AbstractImporter::setUrlGenerator($this->app[UrlGenerator::class]);
    }

    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(SeoHandler::class, function ($app) {
            return $this->createSeoHandler($app);
        });

        $this->app->alias(SeoHandler::class, 'xe.seo');
    }

    private function createSeoHandler(Application $app): SeoHandler
    {
        $proxyClass = $app[InterceptionHandler::class]->proxy(SeoHandler::class, 'SeoHandler');

        $setting = new Setting(
            $app[ConfigManager::class],
            $app[Storage::class],
            $app[MediaManager::class],
            $app['xe.keygen'],
        );

        $frontend = $app[FrontendHandler::class];

        return new $proxyClass(
            $this->createImporters($frontend, $app[Request::class], $setting),
            $setting,
            $app[Translator::class],
            $frontend,
            $app['xe.presenter'],
        );
    }

    private function createImporters(FrontendHandler $frontend, Request $request, Setting $setting): array
    {
        return [
            new BasicImporter($frontend, $request),
            new OpenGraphImporter($frontend, $request),
            new TwitterCardImporter($frontend, $request, $setting->get('twitterUsername')),
        ];
    }
}
