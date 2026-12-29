<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Xpressengine\Http\Request;
use Xpressengine\Routing\InstanceRoute;
use Xpressengine\Seo\LocalizedUrls;
use Xpressengine\Site\SiteHandler;
use Xpressengine\User\Models\Guest;

final class SitemapController
{
    public function index(Request $request, SiteHandler $sites, LocalizedUrls $links): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';

        foreach ($this->publicPaths($sites) as $path) {
            $urls = $links->forPage($request, $path, moduleRelative: true);
            $alternates = '';

            foreach ($links->alternates($urls) as $language => $url) {
                $alternates .= '<xhtml:link rel="alternate" hreflang="'.e($language).'" href="'.e($url).'"/>';
            }

            foreach ($urls as $url) {
                $xml .= '<url><loc>'.e($url).'</loc>'.$alternates.'</url>';
            }
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function publicPaths(SiteHandler $sites): iterable
    {
        $site = $sites->getCurrentSiteKey();
        $home = $sites->getHomeInstanceId($site);
        $guest = Gate::forUser(new Guest);

        if ($home === null) {
            yield '/';
        }

        // Only registered module entry points, never arbitrary menu links or action URLs.
        $routes = InstanceRoute::query()->where('site_key', $site)->with('menuItem.ancestors')->lazyById();

        foreach ($routes as $route) {
            $path = trim($route->url, '/');
            $segment = rawurldecode($path);

            if (in_array($segment, ['', '.', '..'], true) || strpbrk($segment, '/\\?#') !== false) {
                continue;
            }

            $item = $route->menuItem;

            if ($item === null || $item->site_key !== $site || ! $guest->allows('access', $item)
                || ! $guest->allows('visible', $item)) {
                continue;
            }

            yield $route->instance_id === $home ? '/' : '/'.$path;
        }
    }
}
