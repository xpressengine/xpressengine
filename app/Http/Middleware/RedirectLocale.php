<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Xpressengine\Http\Enums\LocaleSource;
use Xpressengine\Http\Request;
use Xpressengine\Translation\LocaleUrlGenerator;

final readonly class RedirectLocale
{
    public function __construct(private Repository $config, private LocaleUrlGenerator $urls)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->getRealMethod() !== 'GET' || ! $request->isMethod('GET')
            || $request->ajax() || $request->expectsJson()
            || $request->query->has('signature') || $request->isSystemPath($request->path())) {
            return $next($request);
        }

        $mode = LocaleSource::fromConfig($this->config->get('xe.lang.locale_type'));

        $legacy = $mode !== LocaleSource::Route && $request->enabledLocaleSegment();

        if ($legacy) {
            $target = $this->urls->switchUrl($request->getLocale(), $request, $request->query->all(), $request->getPathInfo());
        } else {
            // Query URLs are public, language-specific canonical links.
            if ($mode === LocaleSource::Input) {
                return $next($request);
            }

            $locale = $request->query->all()['_l'] ?? null;

            if (! is_string($locale) || ! in_array($locale, $this->config->get('xe.lang.locales', []), true)) {
                $locale = $request->getLocale();

                if ($request->enabledLocaleSegment() || ($mode === LocaleSource::Domain
                    && strcasecmp($request->getHttpHost(), (string) $this->config->get('xe.lang.locale_domains.'.$locale)) === 0)) {
                    return $next($request);
                }
            }

            $target = $this->urls->switchUrl($locale, $request);
        }

        if ($target === null || $target === $request->fullUrl()) {
            return $next($request);
        }

        return new RedirectResponse($target, Response::HTTP_FOUND, ['Cache-Control' => 'private, no-store']);
    }
}
