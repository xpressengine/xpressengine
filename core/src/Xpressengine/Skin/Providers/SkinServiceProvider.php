<?php

/**
 * Class SkinServiceProvider
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Class SkinServiceProvider
 *
 * Skin 도메인의 기존 서비스 provider entry point다.
 *
 * - 시장형 구조에 맞춘 세부 provider들을 조립한다.
 * - 앱 설정(`config/app.php`)에서 직접 등록되어 Skin 도메인 provider 묶음을 로드한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinServiceProvider extends ServiceProvider
{
    /**
     * 세부 provider를 순서대로 등록한다.
     */
    public function register(): void
    {
        $this->app->register(SkinBindServiceProvider::class);
        $this->app->register(SkinComponentServiceProvider::class);
    }
}
