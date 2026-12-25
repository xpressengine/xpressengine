<?php

/**
 * Class SkinBindServiceProvider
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

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;
use Xpressengine\Mobile\MobileDetector;
use Xpressengine\Skin\Actions\RenderSettingsSkinAction;
use Xpressengine\Skin\Actions\RenderSkinAction;
use Xpressengine\Skin\Actions\ResolveAssignedSkinAction;
use Xpressengine\Skin\Actions\SkinErrorResponseAction;
use Xpressengine\Skin\Actions\SkinSettingFileAction;
use Xpressengine\Skin\Actions\SkinSettingsAction;
use Xpressengine\Skin\SkinEntityFactory;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Skin\Stores\DefaultSkinStore;
use Xpressengine\Skin\Stores\SkinComponentStore;
use Xpressengine\Skin\Stores\SkinConfigStore;
use Xpressengine\Skin\Stores\SkinErrorDisplayRatingStore;
use Xpressengine\Skin\Stores\SkinInstanceStore;

/**
 * Class SkinBindServiceProvider
 *
 * SkinHandler 바인딩과 `xe.skin` alias를 담당한다.
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinBindServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * Register bindings.
     */
    public function register(): void
    {
        // Skin 관련 저장소는 요청 수명주기 동안 단일 인스턴스로 유지한다.
        $this->app->singleton(SkinComponentStore::class);
        $this->app->singleton(SkinConfigStore::class);

        $this->app->singleton(
            DefaultSkinStore::class,
            static function (Application $app): DefaultSkinStore {
                $skinConfigStore = $app->make(SkinConfigStore::class);

                return new DefaultSkinStore(
                    $skinConfigStore->defaultSkins(),
                    $skinConfigStore->defaultSettingsSkins(),
                );
            },
        );

        $this->app->singleton(SkinInstanceStore::class);
        $this->app->singleton(SkinSettingFileAction::class);
        $this->app->singleton(SkinSettingsAction::class);

        $this->app->singleton(
            SkinErrorDisplayRatingStore::class,
            static function (Application $app): SkinErrorDisplayRatingStore {
                $configuredDisplayRatings = $app->make(ConfigRepository::class)
                    ->get('xe.skin.error.display_ratings', []);
                $configuredDisplayRatings = is_array($configuredDisplayRatings) ? $configuredDisplayRatings : [];

                return new SkinErrorDisplayRatingStore(
                    $app['xe.register'],
                    $configuredDisplayRatings,
                );
            },
        );

        $this->app->singleton(
            SkinErrorResponseAction::class,
            static fn (Application $app): SkinErrorResponseAction => new SkinErrorResponseAction(
                $app->make(ExceptionHandler::class),
                $app['view'],
                $app->make(SkinErrorDisplayRatingStore::class),
            ),
        );

        $this->app->singleton(
            RenderSkinAction::class,
            static fn (Application $app): RenderSkinAction => new RenderSkinAction(
                $app->make(ResolveAssignedSkinAction::class),
                $app->make(DefaultSkinStore::class),
                $app->make(SkinComponentStore::class),
                $app->make(SkinEntityFactory::class),
                $app->make(SkinErrorResponseAction::class),
                $app['auth']->guard(),
            ),
        );

        $this->app->singleton(
            RenderSettingsSkinAction::class,
            static fn (Application $app): RenderSettingsSkinAction => new RenderSettingsSkinAction(
                $app->make(SkinComponentStore::class),
                $app->make(SkinInstanceStore::class),
                $app->make(SkinEntityFactory::class),
                $app->make(SkinErrorResponseAction::class),
                $app['auth']->guard(),
            ),
        );

        $this->app->singleton(
            SkinHandler::class,
            fn (): SkinHandler => $this->makeSkinHandler(),
        );

        $this->app->alias(SkinHandler::class, 'xe.skin');
    }

    /**
     * 이 provider가 제공하는 서비스 목록이다.
     *
     * @return array<int, class-string|string>
     */
    public function provides(): array
    {
        return [
            SkinComponentStore::class,
            SkinConfigStore::class,
            DefaultSkinStore::class,
            SkinInstanceStore::class,
            SkinSettingFileAction::class,
            SkinSettingsAction::class,
            SkinErrorDisplayRatingStore::class,
            SkinErrorResponseAction::class,
            RenderSkinAction::class,
            RenderSettingsSkinAction::class,
            SkinHandler::class,
            'xe.skin',
        ];
    }

    /**
     * proxy class를 통해 SkinHandler를 생성한다.
     *
     * @throws BindingResolutionException
     */
    private function makeSkinHandler(): SkinHandler
    {
        $this->deleteStaleSkinHandlerProxy();

        /** @var class-string<SkinHandler> $proxyClass */
        $proxyClass = $this->app->make('xe.interception')->proxy(
            SkinHandler::class,
            'XeSkin',
        );

        $skinComponentStore = $this->app->make(SkinComponentStore::class);
        $skinEntityFactory = $this->app->make(SkinEntityFactory::class);
        $skinInstanceStore = $this->app->make(SkinInstanceStore::class);
        $defaultSkinStore = $this->app->make(DefaultSkinStore::class);
        $resolveAssignedSkinAction = $this->app->make(ResolveAssignedSkinAction::class);
        $mobileDetector = $this->app->make(MobileDetector::class);
        $skinSettingsAction = $this->app->make(SkinSettingsAction::class);
        $renderSettingsSkinAction = $this->app->make(RenderSettingsSkinAction::class);

        return new $proxyClass(
            $skinComponentStore,
            $skinEntityFactory,
            $skinInstanceStore,
            $defaultSkinStore,
            $resolveAssignedSkinAction,
            $mobileDetector,
            $skinSettingsAction,
            $renderSettingsSkinAction,
        );
    }

    /**
     * 기존 SkinHandler proxy가 오래된 생성자 계약을 재사용하지 않도록 정리한다.
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    private function deleteStaleSkinHandlerProxy(): void
    {
        $proxiesPath = $this->app->make('path.proxies');

        if (! is_string($proxiesPath) || $proxiesPath === '') {
            return;
        }

        $proxyPath = rtrim($proxiesPath, DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            .'Proxy_'.str_replace('\\', '_', SkinHandler::class).'.php';

        if (! is_file($proxyPath)) {
            return;
        }

        $skinHandlerPath = (new ReflectionClass(SkinHandler::class))->getFileName();

        if ($skinHandlerPath === false) {
            return;
        }

        $skinHandlerModifiedAt = filemtime($skinHandlerPath);
        $proxyModifiedAt = filemtime($proxyPath);

        if (
            $skinHandlerModifiedAt === false
            || $proxyModifiedAt === false
            || $skinHandlerModifiedAt <= $proxyModifiedAt
        ) {
            return;
        }

        unlink($proxyPath);
    }
}
