<?php

/**
 * Class PresenterBindServiceProvider
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Providers;

use Illuminate\Support\ServiceProvider;
use Xpressengine\Http\RequestRebinding;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Presenter\Html\HtmlPresenter;
use Xpressengine\Presenter\Json\JsonPresenter;
use Xpressengine\Presenter\Presenter;
use Xpressengine\Presenter\Redirector;
use Xpressengine\Routing\InstanceConfig;
use Xpressengine\Theme\Actions\RenderThemeAction;

/**
 * Class PresenterBindServiceProvider
 *
 * Presenter 계층의 컨테이너 바인딩만 담당한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PresenterBindServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerPresenter();
        $this->registerFrontend();
        $this->registerRedirector();

        RequestRebinding::listen($this->app, static function ($app, $request): void {
            if ($app->resolved(Presenter::class)) {
                $app->make(Presenter::class)->resetForRequest($request);
            }

            if ($app->resolved(FrontendHandler::class)) {
                $app->make(FrontendHandler::class)->resetTags();
            }
        });
    }

    /**
     * Presenter format resolver를 등록하고 HtmlPresenter wrapper 설정을 부트스트랩한다.
     *
     * HtmlPresenter 생성에는 RenderThemeAction이 필요하므로 컨테이너에서 해석해 현재 theme 렌더링 경계를 유지한다.
     */
    private function registerPresenter(): void
    {
        $this->app->singleton(
            abstract: Presenter::class,
            concrete: function ($app) {
                $proxyClass = $app[InterceptionHandler::class]->proxy(
                    targetClass: Presenter::class,
                    alias: 'Presenter',
                );

                /** @var Presenter $presenter */
                $presenter = new $proxyClass(
                    $app['view'],
                    $app['request'],
                    $app['xe.theme'],
                    $app['xe.skin'],
                    $app['xe.settings'],
                    InstanceConfig::instance(),
                );

                /** @var HtmlPresenter $htmlProxy */
                $htmlProxy = $app[InterceptionHandler::class]->proxy(
                    targetClass: HtmlPresenter::class,
                    alias: 'HtmlRenderer',
                );

                /** @var JsonPresenter $jsonProxy */
                $jsonProxy = $app[InterceptionHandler::class]->proxy(
                    targetClass: JsonPresenter::class,
                    alias: 'JsonRenderer',
                );

                // HTML 렌더러는 SEO, widget parser, theme action, wrapper config를 묶어 요청별 인스턴스로 조립한다.
                $presenter->register(
                    $htmlProxy::format(),
                    function (Presenter $presenter) use ($app, $htmlProxy) {
                        $commonHtmlWrapper = (string) $app['config']['xe.HtmlWrapper.common'];
                        $popupHtmlWrapper = (string) $app['config']['xe.HtmlWrapper.popup'];

                        return new $htmlProxy(
                            $presenter,
                            $app->make('xe.seo'),
                            $app->make('xe.widget.parser'),
                            $app->make(RenderThemeAction::class),
                            $commonHtmlWrapper,
                            $popupHtmlWrapper,
                        );
                    },
                );

                // JSON 렌더러는 추가 조립 의존성 없이 presenter 상태만 감싸 응답 포맷을 바꾼다.
                $presenter->register(
                    $jsonProxy::format(),
                    static function (Presenter $presenter) use ($jsonProxy) {
                        return new $jsonProxy($presenter);
                    },
                );

                return $presenter;
            },
        );

        $this->app->alias(Presenter::class, 'xe.presenter');
    }

    /**
     * 빈 FrontendHandler를 먼저 바인딩해 tag provider가 resolving hook으로 확장하게 한다.
     */
    private function registerFrontend(): void
    {
        $this->app->singleton(
            abstract: FrontendHandler::class,
            concrete: function ($app) {
                $frontendHandler = $app[InterceptionHandler::class]->proxy(
                    FrontendHandler::class,
                    'XeFrontend',
                );

                return new $frontendHandler;
            },
        );

        $this->app->alias(FrontendHandler::class, 'xe.frontend');
    }

    /**
     * XE redirect facade가 Laravel 세션 flash API를 그대로 사용할 수 있게 세션을 주입한다.
     */
    private function registerRedirector(): void
    {
        $this->app->singleton(
            abstract: Redirector::class,
            concrete: static function ($app) {
                $redirector = new Redirector($app['url']);

                if (isset($app['session.store'])) {
                    $redirector->setSession($app['session.store']);
                }

                return $redirector;
            },
        );

        $this->app->alias(Redirector::class, 'xe.redirect');
    }
}
