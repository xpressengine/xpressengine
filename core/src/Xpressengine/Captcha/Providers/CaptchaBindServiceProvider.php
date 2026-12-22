<?php

/**
 * Class CaptchaBindServiceProvider
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Providers;

use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Captcha\CaptchaManager;
use Xpressengine\Captcha\Contracts\LocalCaptchaVerifier as LocalCaptchaVerifierContract;
use Xpressengine\Captcha\Services\CaptchaSettingsService;
use Xpressengine\Captcha\Stores\CaptchaPersistedConfigStore;
use Xpressengine\Captcha\Stores\CaptchaRuntimeConfigStore;
use Xpressengine\Captcha\Stores\SupportedCaptchaDriverStore;
use Xpressengine\Captcha\Support\LocalCaptchaVerifier;
use Xpressengine\Interception\InterceptionHandler;

/**
 * Class CaptchaBindServiceProvider
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class CaptchaBindServiceProvider extends ServiceProvider implements DeferrableProvider
{
    private array $interceptMap = [CaptchaManager::class => 'Captcha'];

    private array $aliasMap = [CaptchaManager::class => 'xe.captcha'];

    private array $bindingMap = [
        LocalCaptchaVerifierContract::class => LocalCaptchaVerifier::class,
        CaptchaPersistedConfigStore::class => CaptchaPersistedConfigStore::class,
        CaptchaRuntimeConfigStore::class => CaptchaRuntimeConfigStore::class,
        SupportedCaptchaDriverStore::class => SupportedCaptchaDriverStore::class,
    ];

    public function register(): void
    {
        $this->registerInterceptors();
        $this->registerAliases();
        $this->registerBindings();
    }

    public function provides(): array
    {
        return [
            'xe.captcha', CaptchaManager::class, CaptchaSettingsService::class,
            LocalCaptchaVerifierContract::class,
            CaptchaPersistedConfigStore::class, CaptchaRuntimeConfigStore::class,
            SupportedCaptchaDriverStore::class,
        ];
    }

    private function registerInterceptors(): void
    {
        foreach ($this->interceptMap as $targetClass => $proxyKey) {
            $this->app->singleton($targetClass, static function (Application $application) use ($targetClass, $proxyKey) {
                $interceptionHandler = $application->make(InterceptionHandler::class);
                $proxyClass = $interceptionHandler->proxy($targetClass, $proxyKey);

                return $application->make($proxyClass);
            });
        }
    }

    private function registerAliases(): void
    {
        foreach ($this->aliasMap as $class => $alias) {
            $this->app->alias($class, $alias);
        }
    }

    private function registerBindings(): void
    {
        foreach ($this->bindingMap as $contract => $implementation) {
            $this->app->singleton($contract, $implementation);
        }
    }
}
