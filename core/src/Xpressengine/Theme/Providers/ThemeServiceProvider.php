<?php

/**
 * Class ThemeServiceProvider
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Class ThemeServiceProvider
 *
 * Theme 도메인 Provider들을 하나의 진입점으로 묶어 등록한다.
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ThemeServiceProvider extends ServiceProvider
{
    /**
     * Theme 도메인 등록 책임을 목적별 Provider로 분배한다.
     */
    public function register(): void
    {
        $this->app->register(ThemeBindServiceProvider::class);
        $this->app->register(ThemeComponentServiceProvider::class);
        $this->app->register(ThemeRouteServiceProvider::class);
    }
}
