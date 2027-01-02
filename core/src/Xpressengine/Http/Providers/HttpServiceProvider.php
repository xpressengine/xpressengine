<?php

/**
 * Class HttpServiceProvider
 *
 * @category    Http
 * @package     Xpressengine\Http\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Http\Providers;

use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Cookie\Factory as CookieFactory;
use Illuminate\Contracts\Foundation\Application as FoundationApplication;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Foundation\Application;
use Xpressengine\Http\Enums\LocaleSource;
use Xpressengine\Http\Request;
use Xpressengine\Http\RequestRebinding;
use Xpressengine\Translation\Translator;

/**
 * Class HttpServiceProvider
 *
 * XE request rebinding 시점의 locale 초기화와 request 보정을 담당한다.
 *
 * - 컨테이너에 rebound된 request 인스턴스에 XE config를 주입한다.
 * - locale 타입(route/domain/query-cookie)에 따라 현재 요청 locale을 결정한다.
 * - 결정된 locale을 cookie와 애플리케이션 locale에 함께 반영한다.
 *
 * @category    Http
 * @package     Xpressengine\Http\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class HttpServiceProvider extends ServiceProvider
{
    /**
     * route locale 전략에서는 URL 첫 번째 raw 세그먼트를 locale 후보로 사용한다.
     */
    private const int LOCALE_SEGMENT_INDEX = 1;

    /**
     * query 기반 locale 전략에서는 이 파라미터 키를 우선 조회한다.
     */
    private const string LOCALE_QUERY_PARAMETER = '_l';

    /**
     * locale 유지에는 이 cookie 키를 사용한다.
     */
    private const string LOCALE_COOKIE_NAME = 'locale';

    /**
     * request rebinding 시점에 XE locale 초기화 훅을 등록한다.
     */
    public function register(): void
    {
        /** @var FoundationApplication&Container $container */
        $container = $this->app;

        // Console commands can bind synthetic requests while retaining their configured locales.
        if (! $container->runningInConsole()) {
            RequestRebinding::listen($container, static function (Container $app): void {
                $app->forgetInstance(Translator::class);
                Facade::clearResolvedInstance(Translator::class);
            });
        }
        $container->rebinding(
            abstract: 'request',
            callback: $this->bootstrapReboundRequest(...),
        );
    }

    /**
     * rebound된 request에 XE 설정과 locale 컨텍스트를 순서대로 반영한다.
     *
     * @throws BindingResolutionException
     */
    private function bootstrapReboundRequest(Application $application, Request $request): void
    {
        /** @var ConfigRepository $configRepository */
        $configRepository = $application['config'];

        $request->setConfig(
            $configRepository,
        );

        $resolvedLocale = $this->determineRequestLocale(
            application: $application,
            request: $request,
            configRepository: $configRepository,
        );

        $this->applyResolvedLocale(
            application: $application,
            request: $request,
            locale: $resolvedLocale,
        );
    }

    /**
     * locale_type 설정에 따라 현재 요청에 적용할 locale을 결정한다.
     *
     * @throws BindingResolutionException
     */
    private function determineRequestLocale(
        Application $application,
        Request $request,
        ConfigRepository $configRepository,
    ): string {
        $localeSource = LocaleSource::fromConfig(
            $configRepository->get('xe.lang.locale_type'),
        );

        // 정규화된 locale source를 기준으로 실제 locale 해석 알고리즘을 선택한다.
        return match ($localeSource) {
            LocaleSource::Route => $this->determineLocaleFromRouteSegment(
                $application,
                $request,
                $configRepository,
            ),
            LocaleSource::Domain => $this->determineLocaleFromDomain($request, $configRepository),
            LocaleSource::Input => $this->determineLocaleFromInputOrCookie(
                $request,
                $configRepository,
            ),
        };
    }

    /**
     * route locale 전략에서 첫 번째 path 세그먼트와 허용 locale 목록을 대조한다.
     *
     * 유효한 locale 세그먼트가 있으면 페이지 URL에 같은 언어 경로를 붙인다.
     *
     * @throws BindingResolutionException
     */
    private function determineLocaleFromRouteSegment(
        Application $application,
        Request $request,
        ConfigRepository $configRepository,
    ): string {
        $localeFromSegment = $request->rawSegment(
            self::LOCALE_SEGMENT_INDEX,
        );

        $supportedLocaleSet = $this->resolveSupportedLocaleSet(
            $configRepository,
        );

        $resolvedLocale = $this->resolveSupportedLocaleCandidate(
            locale: $localeFromSegment,
            supportedLocaleSet: $supportedLocaleSet,
        );

        if ($resolvedLocale === null) {
            return $this->resolveFallbackLocale();
        }

        // 플러그인 정적 파일은 언어별 경로가 아닌 설치 경로에서 제공한다.
        $application['url']->formatPathUsing(
            static fn (string $path): string => preg_match('#^/plugins/[^/]+/assets/#', $path) === 1
                ? $path
                : '/'.$resolvedLocale.$path,
        );

        $request->enableLocaleSegment();

        return $resolvedLocale;
    }

    /**
     * domain locale 전략에서 현재 host에 매핑된 locale을 해석한다.
     *
     * @throws BindingResolutionException
     */
    private function determineLocaleFromDomain(Request $request, ConfigRepository $configRepository): string
    {
        $hostLocaleMap = $this->resolveHostLocaleMap($configRepository);
        $resolvedLocale = $hostLocaleMap[$request->getHttpHost()] ?? null;

        if (is_string($resolvedLocale)) {
            return $resolvedLocale;
        }

        return $this->resolveFallbackLocale();
    }

    /**
     * query/cookie locale 전략에서 요청 입력과 cookie 값을 우선 사용한다.
     *
     * @throws BindingResolutionException
     */
    private function determineLocaleFromInputOrCookie(Request $request, ConfigRepository $configRepository): string
    {
        $localeFromQuery = $request->query(self::LOCALE_QUERY_PARAMETER);
        $localeFromCookie = $request->cookie(self::LOCALE_COOKIE_NAME);

        $candidateLocale = $localeFromQuery ?: $localeFromCookie;

        $supportedLocaleSet = $this->resolveSupportedLocaleSet(
            $configRepository,
        );

        $resolvedLocale = $this->resolveSupportedLocaleCandidate(
            locale: $candidateLocale,
            supportedLocaleSet: $supportedLocaleSet,
        );

        if ($resolvedLocale === null) {
            return $this->resolveFallbackLocale();
        }

        return $resolvedLocale;
    }

    /**
     * 해석된 locale을 cookie와 application 상태에 함께 반영한다.
     */
    private function applyResolvedLocale(Application $application, Request $request, string $locale): void
    {
        $this->queueLocaleCookie(
            application: $application,
            request: $request,
            locale: $locale,
        );

        $application->setLocale($locale);
    }

    /**
     * locale cookie를 영구 저장해 다음 요청부터 같은 locale을 재사용하게 한다.
     */
    private function queueLocaleCookie(Application $application, Request $request, string $locale): void
    {
        // locale 쿠키는 서버 렌더링에서만 쓰므로 JS 접근을 막고(httpOnly),
        // HTTPS 요청일 때만 Secure 플래그를 붙여 전송한다.
        $application['cookie']->queue(
            $application[CookieFactory::class]->forever(
                name: self::LOCALE_COOKIE_NAME,
                value: $locale,
                path: null,
                domain: null,
                secure: $request->isSecure(),
                httpOnly: true,
            ),
        );
    }

    /**
     * 지원 locale 목록을 존재 여부 판별용 set 형태로 정규화한다.
     *
     * 설정 오염으로 빈 문자열이나 비문자열 값이 섞여 있어도 존재 여부 판별에는
     * 유효한 locale 문자열만 사용하도록 입력을 먼저 정리한다.
     *
     * @return array<string, true>
     */
    private function resolveSupportedLocaleSet(ConfigRepository $configRepository): array
    {
        $locales = $configRepository->get('xe.lang.locales', []);

        if (! is_array($locales)) {
            return [];
        }

        $resolvedLocales = array_filter(
            $locales,
            static fn (mixed $locale): bool => is_string($locale) && $locale !== '',
        );

        return array_fill_keys(
            array_values($resolvedLocales),
            value: true,
        );
    }

    /**
     * locale 후보가 허용된 문자열일 때만 그대로 반환한다.
     *
     * @param array<string, true> $supportedLocaleSet
     */
    private function resolveSupportedLocaleCandidate(mixed $locale, array $supportedLocaleSet): ?string
    {
        if (! is_string($locale) || ! isset($supportedLocaleSet[$locale])) {
            return null;
        }

        return $locale;
    }

    /**
     * locale => domain 설정을 host => locale 조회용 맵으로 정규화한다.
     *
     * 설정 원본은 locale을 key로 가지지만, 요청 처리 단계에서는 현재 host로 locale을
     * 찾아야 하므로 조회 방향을 뒤집은 맵으로 정리한다.
     *
     * @return array<string, string>
     */
    private function resolveHostLocaleMap(ConfigRepository $configRepository): array
    {
        $localeDomains = $configRepository->get('xe.lang.locale_domains', []);

        if (! is_array($localeDomains)) {
            return [];
        }

        $hostLocaleMap = [];

        // 요청 시점에는 현재 host로 locale을 찾아야 하므로 locale => domain 설정을 역방향으로 정리한다.
        foreach ($localeDomains as $locale => $domain) {
            if (
                ! is_string($locale)
                || ! is_string($domain)
                || $domain === ''
            ) {
                continue;
            }

            $hostLocaleMap[$domain] = $locale;
        }

        return $hostLocaleMap;
    }

    /**
     * 요청별 locale 해석이 실패했을 때 translator가 보유한 기본 locale로 되돌린다.
     *
     * @throws BindingResolutionException
     */
    private function resolveFallbackLocale(): string
    {
        return $this->app->make(Translator::class)->getLocale();
    }
}
