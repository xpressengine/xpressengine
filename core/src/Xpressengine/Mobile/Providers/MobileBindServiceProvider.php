<?php

/**
 * Class MobileBindServiceProvider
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

use Closure;
use Detection\MobileDetect;
use Illuminate\Contracts\Cookie\QueueingFactory as CookieJar;
use Illuminate\Contracts\Foundation\Application as ApplicationContract;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Http\Request as HttpRequest;
use Xpressengine\Mobile\MobileDetector;
use Xpressengine\Mobile\Stores\MobileModeCookieStore;

/**
 * Class MobileBindServiceProvider
 *
 * @category    Mobile
 * @package     Xpressengine\Mobile\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MobileBindServiceProvider extends ServiceProvider
{
    private const array MOBILE_ALIASES = [MobileDetector::class => 'xe.mobile'];

    public function register(): void
    {
        $this->registerDetector();
        $this->registerAliases();
        $this->bindReboundRequestResolver();
        $this->bindCurrentRequestResolver();
    }

    private function registerDetector(): void
    {
        if (! $this->app->bound(MobileDetect::class)) {
            $this->app->singleton(
                MobileDetect::class,
                static fn (): MobileDetect => new MobileDetect(),
            );
        }

        $this->app->singleton(
            MobileModeCookieStore::class,
            static function (ApplicationContract $application): MobileModeCookieStore {
                return new MobileModeCookieStore($application->make(CookieJar::class));
            },
        );

        $this->app->singleton(
            MobileDetector::class,
            static function (ApplicationContract $application): MobileDetector {
                return new MobileDetector(
                    $application->make(MobileDetect::class),
                    $application->make(MobileModeCookieStore::class),
                );
            },
        );
    }

    private function registerAliases(): void
    {
        foreach (self::MOBILE_ALIASES as $abstract => $alias) {
            $this->app->alias($abstract, $alias);
        }
    }

    private function bindReboundRequestResolver(): void
    {
        /** @var Application $application The framework application owns request rebinding callbacks. */
        $application = $this->app;
        $application->rebinding('request', function (ApplicationContract $application, Request $request): void {
            if ($request instanceof HttpRequest) {
                $mobileDetector = $this->resolveMobileDetector($application);
                $mobileResolver = $this->createMobileResolver($mobileDetector);
                $request->setMobileResolver($mobileResolver);
            }
        });
    }

    private function bindCurrentRequestResolver(): void
    {
        if (! $this->app->bound('request')) {
            return;
        }

        $request = $this->app->make(abstract: 'request');

        if ($request instanceof HttpRequest) {
            $mobileDetector = $this->resolveMobileDetector($this->app);
            $mobileResolver = $this->createMobileResolver($mobileDetector);
            $request->setMobileResolver($mobileResolver);
        }
    }

    private function resolveMobileDetector(ApplicationContract $application): MobileDetector
    {
        return $application->make(MobileDetector::class);
    }

    private function createMobileResolver(MobileDetector $mobileDetector): Closure
    {
        return static fn (Request $request, bool $byUserAgent = false): bool => $mobileDetector->detect(
            $request,
            $byUserAgent,
        );
    }
}
