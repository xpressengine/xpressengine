<?php

/**
 * Class CaptchaComponentServiceProvider
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Providers;

use Illuminate\Support\ServiceProvider;
use Xpressengine\Captcha\UIObjects\Captcha;
use Xpressengine\Plugin\PluginRegister;

/**
 * Class CaptchaComponentServiceProvider
 *
 * CAPTCHA UI 객체를 플러그인 레지스터에 연결한다.
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CaptchaComponentServiceProvider extends ServiceProvider
{
    /**
     * 지연 등록할 CAPTCHA 컴포넌트 목록이다.
     *
     * @var array<int, class-string>
     */
    private array $components = [
        Captcha::class,
    ];

    /**
     * PluginRegister가 해석될 때 CAPTCHA 컴포넌트를 지연 등록한다.
     */
    public function register(): void
    {
        $callback = fn (PluginRegister $registry) => $this->registerComponents($registry);
        $this->app->resolving(PluginRegister::class, $callback);

        if ($this->app->resolved(PluginRegister::class)) {
            $callback($this->app->make(PluginRegister::class));
        }
    }

    /**
     * 아직 등록되지 않은 CAPTCHA 컴포넌트만 레지스터에 추가한다.
     *
     * @param PluginRegister $pluginRegister 플러그인 레지스터
     */
    private function registerComponents(PluginRegister $pluginRegister): void
    {
        foreach ($this->components as $component) {
            if ($pluginRegister->get($component::getId()) === null) {
                $pluginRegister->add($component);
            }
        }
    }
}
