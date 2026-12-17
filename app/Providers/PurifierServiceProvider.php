<?php

/**
 * PurifierServiceProvider.php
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
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class PurifierServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        // 호출자가 변경한 허용 규칙이 다른 필터에 섞이지 않도록 매번 새로 생성한다.
        $this->app->bind(HTMLPurifier::class, function ($app) {
            return new HTMLPurifier($this->createConfig($app[Repository::class]));
        });

        $this->app->alias(HTMLPurifier::class, 'purifier');
    }

    private function createConfig(Repository $settings): HTMLPurifier_Config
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
