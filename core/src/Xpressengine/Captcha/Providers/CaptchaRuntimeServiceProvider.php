<?php

/**
 * Class CaptchaRuntimeServiceProvider
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

declare(strict_types=1);

namespace Xpressengine\Captcha\Providers;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Mews\Captcha\CaptchaController;
use RuntimeException;
use Xpressengine\Captcha\Stores\CaptchaPersistedConfigStore;
use Xpressengine\Captcha\Stores\CaptchaRuntimeConfigStore;
use Xpressengine\Captcha\Stores\SupportedCaptchaDriverStore;
use Xpressengine\Captcha\Support\LocalCaptchaVerifier;
use Xpressengine\Support\Exceptions\XpressengineException;

final class CaptchaRuntimeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app instanceof Application) {
            $this->app->booted($this->restrictImageRoutes(...));

            // Site credentials must never be baked into the shared config cache.
            if ($this->app->runningConsoleCommand('config:cache', 'optimize')) {
                return;
            }
        }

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

        if ($settings['driver'] !== null && $supported->supportsDriver($settings['driver'])) {
            $runtime->setDefaultDriverName($settings['driver']);
        }
        $runtime->mergeDriverConfigs($supported->filterDriverConfigs($settings['apis']));
    }

    private function restrictImageRoutes(): void
    {
        $routes = $this->app->make('router')->getRoutes();

        foreach (['getCaptcha', 'getCaptchaApi'] as $action) {
            $routes->getByAction(CaptchaController::class.'@'.$action)
                ?->whereIn('config', LocalCaptchaVerifier::PRESETS);
        }
    }
}
