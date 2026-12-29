<?php

/**
 * Class SkinComponentServiceProvider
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
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Skin\Components\UIObjects\SkinSelectUIObject;

/**
 * Class SkinComponentServiceProvider
 *
 * Skin UI 컴포넌트의 PluginRegister 등록 타이밍을 연결한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinComponentServiceProvider extends ServiceProvider
{
    /**
     * PluginRegister resolve 훅을 등록한다.
     */
    public function register(): void
    {
        $this->app->resolving(
            PluginRegister::class,
            function (PluginRegister $pluginRegister): void {
                $this->registerComponents($pluginRegister);
            },
        );
    }

    /**
     * Skin 설정 UIObject를 중복 없이 PluginRegister에 등록한다.
     */
    private function registerComponents(PluginRegister $pluginRegister): void
    {
        if ($pluginRegister->get(SkinSelectUIObject::class) === null) {
            $pluginRegister->add(SkinSelectUIObject::class);
        }
    }
}
