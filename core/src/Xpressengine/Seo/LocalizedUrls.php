<?php

declare(strict_types=1);

namespace Xpressengine\Seo;

use Xpressengine\Http\Request;
use Xpressengine\Translation\LocaleUrlGenerator;

final class LocalizedUrls
{
    public function __construct(private readonly LocaleUrlGenerator $generator)
    {
    }

    /**
     * @return array<string, string> Enabled locale codes mapped to absolute URLs.
     */
    public function forPage(Request $request, ?string $contentUrl = null, bool $moduleRelative = false): array
    {
        $locales = config('xe.lang.locales');
        $path = $contentUrl === null ? $request->path() : (string) parse_url($contentUrl, PHP_URL_PATH);
        $path = trim(rawurldecode($path), '/');
        [$first, $rest] = array_pad(explode('/', $path, 2), 2, '');

        if (config('xe.lang.locale_type') === 'route' && in_array($first, $locales, true)) {
            $path = $rest;
        }

        if ($request->isSystemPath($path) || preg_match('~^(auth|user|media_library|spotlights)(/|$)~i', $path)) {
            return [];
        }

        // The generator strips one installation prefix, even when the module has the same slug.
        if ($moduleRelative) {
            $contentUrl = $request->getBaseUrl().$contentUrl;
        }
        $urls = [];

        foreach ($locales as $locale) {
            $url = $this->generator->seo($locale, $request, $contentUrl);

            if ($url !== null) {
                $urls[$locale] = $url;
            }
        }

        return $urls;
    }

    /**
     * @param array<string, string> $urls
     */
    public function alternates(array $urls): iterable
    {
        foreach ($urls as $locale => $url) {
            yield str_replace('_', '-', $locale) => $url;
        }

        $default = config('xe.lang.locales.0');

        if (isset($urls[$default])) {
            yield 'x-default' => $urls[$default];
        }
    }
}
