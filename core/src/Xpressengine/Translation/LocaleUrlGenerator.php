<?php

declare(strict_types=1);

namespace Xpressengine\Translation;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;

final readonly class LocaleUrlGenerator
{
    public function __construct(private Repository $config)
    {
    }

    public function seo(string $locale, Request $request, ?string $contentUrl = null): ?string
    {
        return $this->build($locale, $request, $contentUrl, []);
    }

    public function switchUrl(string $locale, Request $request, array $params = [], ?string $contentUrl = null): ?string
    {
        $url = $this->build($locale, $request, $contentUrl, $params);

        if ($url === null || $this->config->get('xe.lang.locale_type') !== 'domain' || ! $request->hasSession()) {
            return $url;
        }

        return app(LocaleSessionHandoff::class)->link($request, $url);
    }

    private function build(string $locale, Request $request, ?string $contentUrl, array $params): ?string
    {
        $locales = $this->config->get('xe.lang.locales', []);

        if (! in_array($locale, $locales, true)) {
            return null;
        }

        $base = $request->getBaseUrl();
        $host = $request->getHttpHost();

        if ($contentUrl === null) {
            // The router may already have stripped the prefix from getPathInfo().
            $path = substr(strtok($request->getUri(), '?'), strlen($request->root())) ?: '/';
            $query = $request->query->all();
        } else {
            $parts = parse_url($contentUrl);

            if ($parts === false || isset($parts['user']) || ! in_array($parts['scheme'] ?? 'https', ['http', 'https'], true)) {
                return null;
            }

            $path = '/'.ltrim($parts['path'] ?? '', '/');

            if ($base !== '' && ($path === $base || str_starts_with($path, $base.'/'))) {
                $path = substr($path, strlen($base)) ?: '/';
            }
            parse_str($parts['query'] ?? '', $query);
        }

        $query = array_merge($query, $params);
        unset($query['_l'], $query['_s']);
        $mode = $this->config->get('xe.lang.locale_type');

        if ($mode === 'route') {
            $first = explode('/', ltrim($path, '/'), 2)[0];

            if (in_array(rawurldecode($first), $locales, true)) {
                $path = substr($path, strlen($first) + 1);
            }
            $path = '/'.rawurlencode($locale).($path === '/' ? '' : $path);
        } elseif ($mode === 'domain') {
            $host = $this->config->get('xe.lang.locale_domains')[$locale] ?? null;

            if (! is_string($host) || ! preg_match('/^[a-z0-9.-]+(?::[0-9]{1,5})?$/iD', $host)
                || ! filter_var('https://'.$host, FILTER_VALIDATE_URL)) {
                return null;
            }
        } else {
            $query['_l'] = $locale;
        }

        $url = $request->getScheme().'://'.$host.$base.$path;
        $search = http_build_query($query, '', '&', PHP_QUERY_RFC3986);

        return $url.($search === '' ? '' : '?'.$search);
    }
}
