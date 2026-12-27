<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Xpressengine\Translation\LocaleSessionHandoff;

final class ShareLocalizeSession
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (! $request->isMethod('GET') || ! $request->query->has('_s')) {
            return $next($request);
        }

        $token = $request->query->all()['_s'];
        $request->query->remove('_s');
        $query = http_build_query($request->query->all(), '', '&', PHP_QUERY_RFC3986);
        // StartSession records the previous URL from QUERY_STRING after this middleware returns.
        $request->server->set('QUERY_STRING', $query);
        $url = strtok($request->getUri(), '?');

        if ($query !== '') {
            $url .= '?'.$query;
        }

        if (is_string($token) && ! $request->prefetch()) {
            $url = app(LocaleSessionHandoff::class)->redeem($request, $url, $token);
        }

        return new RedirectResponse($url, 302, [
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
