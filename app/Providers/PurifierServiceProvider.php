<?php

/**
 * Class PurifierServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Providers;

use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\ServiceProvider;

/**
 * Class PurifierServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PurifierServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->registerHtmlPurifier();
    }

    private function registerHtmlPurifier(): void
    {
        // A caller's mutable rules must not leak into another purification boundary.
        $this->app->bind(
            HTMLPurifier::class,
            function ($app) {
                return new HTMLPurifier($this->createPurifierConfig($app[Repository::class]));
            },
        );

        $this->app->alias(HTMLPurifier::class, 'purifier');
    }

    private function createPurifierConfig(Repository $settings): HTMLPurifier_Config
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->autoFinalize = $settings->get('purifier.finalize');
        $config->loadArray(array_merge(
            [
                'Core.Encoding' => $settings->get('purifier.encoding'),
                'Cache.SerializerPath' => $settings->get('purifier.cachePath'),
            ],
            $settings->get('purifier.settings.default'),
        ));

        return $config;
    }
}
