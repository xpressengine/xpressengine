<?php

/**
 * Class SeoBindServiceProvider
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Seo\Providers;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;
use RuntimeException;
use Xpressengine\Foundation\Application;
use Xpressengine\Http\RequestRebinding;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Seo\Renderers\Contracts\Renderer;
use Xpressengine\Seo\SeoHandler;
use Xpressengine\Seo\SeoRendererExecutor;
use Xpressengine\Seo\SeoSetting;

/**
 * Class SeoBindServiceProvider
 *
 * SEO 바인딩 서비스 프로바이더.
 *
 * SEO 도메인의 핵심 서비스(SeoHandler 등)를 서비스 컨테이너에 바인딩하고 의존성을 설정합니다.
 *
 * @category    Seo
 * @package     Xpressengine\Seo\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @see config/seo.php
 */
final class SeoBindServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * 관리자 설정 화면 요청에서 사용할 resolver 설정 컨텍스트 키다.
     *
     * `config/seo.php`의 `seo.resolvers.contexts.settings` 항목과 연결된다.
     */
    private const string CONTEXT_SETTINGS = 'settings';

    /**
     * 일반 사용자 페이지 요청에서 사용할 resolver 설정 컨텍스트 키다.
     *
     * `config/seo.php`의 `seo.resolvers.contexts.user` 항목과 연결된다.
     */
    private const string CONTEXT_USER = 'user';

    /**
     * 컨테이너 alias 매핑
     *
     * @var array<class-string, string>
     */
    private array $aliasMap = [
        SeoHandler::class => 'xe.seo',
    ];

    /**
     * SEO 핵심 서비스 바인딩과 alias 등록을 초기화한다.
     */
    public function register(): void
    {
        $this->registerSeoHandler();
        $this->registerAliases();

        RequestRebinding::listen(
            $this->app,
            static function ($app): void {
                // The metadata resolver depends on the current public/settings route.
                $app->forgetInstance(SeoHandler::class);
                Facade::clearResolvedInstance(SeoHandler::class);
            },
        );
    }

    /**
     * 이 Provider가 제공하는 서비스 목록.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            SeoHandler::class,
            SeoRendererExecutor::class,
            'xe.seo',
        ];
    }

    /**
     * SeoHandler를 싱글턴으로 등록합니다.
     *
     * Interception Proxy를 적용하여 AOP 기능을 활성화하고,
     * 실행 컨텍스트(Settings/User)에 맞는 MetadataResolver를 주입합니다.
     *
     * @uses config/seo.php
     */
    private function registerSeoHandler(): void
    {
        $this->registerSeoRendererExecutor();

        $this->app->singleton(
            static function (Application $application): SeoHandler {
                $repository = $application->make(
                    ConfigRepository::class,
                );

                /** @var InterceptionHandler $interceptionHandler */
                $interceptionHandler = $application->make(
                    abstract: InterceptionHandler::class,
                );

                $proxyClass = $interceptionHandler->proxy(
                    targetClass: SeoHandler::class,
                    alias: 'SeoHandler',
                );

                $context = is_settings()
                    ? self::CONTEXT_SETTINGS
                    : self::CONTEXT_USER;

                // 현재 문맥에 맞는 metadata resolver와 SEO 실행 의존성을 묶어
                // interception proxy가 적용된 SeoHandler 인스턴스를 조립한다.
                $seoHandler = new $proxyClass(
                    $application->make(
                        $repository->get(
                            'seo.resolvers.contexts.'.$context,
                            $repository->get('seo.resolvers.default'),
                        ),
                    ),
                    $application->make(SeoRendererExecutor::class),
                    $application->make(SeoSetting::class),
                );

                if (! $seoHandler instanceof SeoHandler) {
                    throw new RuntimeException(
                        'SEO proxy must resolve to SeoHandler.',
                    );
                }

                return $seoHandler;
            },
        );
    }

    /**
     * SeoRendererExecutor를 등록하고 기본 Renderer들을 추가합니다.
     *
     * @uses config/seo.php
     */
    private function registerSeoRendererExecutor(): void
    {
        $this->app->singleton(
            abstract: SeoRendererExecutor::class,
        );

        $this->app->resolving(
            abstract: SeoRendererExecutor::class,
            callback: static function (SeoRendererExecutor $seoRendererExecutor, Application $application): void {
                $repository = $application->make(ConfigRepository::class);
                $renderers = $repository->get('seo.renderers', []);

                if (! is_array($renderers)) {
                    return;
                }

                foreach ($renderers as $renderer) {
                    if (! is_string($renderer)) {
                        continue;
                    }

                    /** @var Renderer $resolvedRenderer */
                    $resolvedRenderer = $application->make($renderer);

                    $seoRendererExecutor->add(
                        $resolvedRenderer,
                    );
                }
            },
        );
    }

    /**
     * 서비스 컨테이너 alias를 등록해 레거시 접근 경로를 유지한다.
     */
    private function registerAliases(): void
    {
        foreach ($this->aliasMap as $class => $alias) {
            $this->app->alias(
                abstract: $class,
                alias: $alias,
            );
        }
    }
}
