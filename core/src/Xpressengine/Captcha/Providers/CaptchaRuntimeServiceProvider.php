<?php

/**
 * Class CaptchaRuntimeServiceProvider
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

declare(strict_types=1);

namespace Xpressengine\Captcha\Providers;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use RuntimeException;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Stores\CaptchaPersistedConfigStore;
use Xpressengine\Captcha\Stores\CaptchaRuntimeConfigStore;
use Xpressengine\Captcha\Stores\SupportedCaptchaDriverStore;
use Xpressengine\Http\RequestRebinding;
use Xpressengine\Support\Exceptions\XpressengineException;

/**
 * Class CaptchaRuntimeServiceProvider
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CaptchaRuntimeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app instanceof Application) {
            // Site credentials must never be baked into the shared config cache.
            if ($this->app->runningConsoleCommand('config:cache', 'optimize')) {
                return;
            }
        }

        if ($this->app instanceof Application && ! $this->app->runningInConsole()) {
            $baseline = $this->app->make(CaptchaRuntimeConfigStore::class)->load();
            RequestRebinding::listen($this->app, function ($app) use ($baseline): void {
                $runtime = $app->make(CaptchaRuntimeConfigStore::class);
                $runtime->setDefaultDriverName($baseline['driver'] ?? '');
                $runtime->setDriverConfigs($baseline['apis']);
                $app->make(CaptchaManager::class)->forgetDrivers();
                $this->loadSiteSettings();
            });
        }

        $this->loadSiteSettings();
    }

    private function loadSiteSettings(): void
    {
        try {
            $settings = $this->app->make(CaptchaPersistedConfigStore::class)->loadCaptchaConfig();
        } catch (BindingResolutionException|RuntimeException|XpressengineException) {
            // The site and its config table may not exist during installation.
            return;
        }

        if ($settings['driver'] === null && $settings['apis'] === []) {
            return;
        }

        $runtime = $this->app->make(CaptchaRuntimeConfigStore::class);
        $supported = $this->app->make(SupportedCaptchaDriverStore::class);

        if ($settings['driver'] === '' || ($settings['driver'] !== null && $supported->supportsDriver($settings['driver']))) {
            $runtime->setDefaultDriverName($settings['driver']);
        }
        $runtime->mergeDriverConfigs($supported->filterDriverConfigs($settings['apis']));
    }
}
