<?php

/**
 * Class MobileServiceProvider
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Mobile\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Class MobileServiceProvider
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MobileServiceProvider extends ServiceProvider
{
    private const array MOBILE_PROVIDERS = [
        MobileBindServiceProvider::class,
        MobileBladeServiceProvider::class,
    ];

    public function register(): void
    {
        foreach (self::MOBILE_PROVIDERS as $mobileProvider) {
            $this->app->register($mobileProvider);
        }
    }
}
