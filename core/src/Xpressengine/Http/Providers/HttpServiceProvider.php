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
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\AcceptHeader;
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

        // The URL generator can outlive an individual request in long-running workers.
        $this->callAfterResolving('url', static function (UrlGenerator $url) use ($container): void {
            $format = $url->pathFormatter();
            $url->formatPathUsing(static function (string $path, $route = null) use ($container, $format): string {
                $path = $format($path, $route);
                $request = $container['request'];

                if (! $request instanceof Request || $container['config']->get('xe.lang.locale_type') !== 'route') {
                    return $path;
                }

                $first = explode('/', ltrim($path, '/'), 2)[0];

                if ($request->isSystemPath($path) || in_array($first, $container['config']->get('xe.lang.locales', []), true)) {
                    return $path;
                }

                return '/'.$request->getLocale().$path;
            });
        });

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

        $locale = $this->determineRequestLocale($request, $configRepository);
        $request->setLocale($locale);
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

    private function determineRequestLocale(Request $request, ConfigRepository $config): string
    {
        $locales = $config->get('xe.lang.locales', []);
        $source = LocaleSource::fromConfig($config->get('xe.lang.locale_type'));

        $segment = explode('/', $request->rawPath(), 2)[0];
        $legacy = $request->getRealMethod() === 'GET' && ! $request->query->has('signature')
            && in_array($segment, $config->get('xe.lang.legacy_prefixes', []), true);

        if ($source === LocaleSource::Route || $legacy) {

            if (in_array($segment, $locales, true)) {
                $request->enableLocaleSegment();

                return $segment;
            }
        } elseif ($source === LocaleSource::Domain) {
            foreach ($config->get('xe.lang.locale_domains', []) as $locale => $host) {
                if (in_array($locale, $locales, true) && is_string($host)
                    && strcasecmp($host, $request->getHttpHost()) === 0) {
                    return $locale;
                }
            }
        }

        foreach ([$request->query->all()['_l'] ?? null, $request->cookie(self::LOCALE_COOKIE_NAME)] as $candidate) {
            if (is_string($candidate) && in_array($candidate, $locales, true)) {
                return $candidate;
            }
        }

        if ($config->get('xe.lang.auto_detect', false)) {
            $browser = $this->browserLocale($request, $locales);

            if ($browser !== null) {
                return $browser;
            }
        }

        return $locales[0] ?? $this->app->make(Translator::class)->getLocale();
    }

    /**
     * @param list<string> $locales
     */
    private function browserLocale(Request $request, array $locales): ?string
    {
        $normalize = static fn (string $code): string => strtolower(str_replace('_', '-', $code));
        $tags = array_flip(array_map($normalize, $locales));

        foreach (AcceptHeader::fromString($request->headers->get('Accept-Language'))->all() as $language) {
            if ($language->getQuality() <= 0) {
                continue;
            }

            $tag = $normalize($language->getValue());

            while ($tag !== '') {
                if (isset($tags[$tag])) {
                    return $locales[$tags[$tag]];
                }

                $tag = substr($tag, 0, strrpos($tag, '-') ?: 0);
            }
        }

        return null;
    }
}
