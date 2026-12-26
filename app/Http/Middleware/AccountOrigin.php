<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Site\SiteHandler;

final readonly class AccountOrigin
{
    public function __construct(private SiteHandler $sites, private Repository $config)
    {
    }

    public function root(): string
    {
        $host = rtrim((string) $this->sites->getCurrentSite()?->host, '/');
        $scheme = parse_url((string) $this->config->get('app.url'), PHP_URL_SCHEME);

        if (! in_array($scheme, ['https', 'http'], true) || $host === '' || strpbrk($host, "\\?#@\r\n\t ") !== false) {
            throw new NotFoundHttpException('Invalid account origin.');
        }

        $root = $scheme.'://'.$host;

        if (! filter_var($root, FILTER_VALIDATE_URL)) {
            throw new NotFoundHttpException('Invalid account origin.');
        }

        return $root;
    }

    public function route(string $name, array $parameters): string
    {
        return $this->root().route($name, $parameters, false);
    }

    public function handle(Request $request, Closure $next): mixed
    {
        $origin = Request::create($this->root());

        if (strcasecmp($request->getHttpHost(), $origin->getHttpHost()) !== 0
            || rtrim($origin->getPathInfo(), '/') !== $request->getBasePath()) {
            throw new NotFoundHttpException('Unknown account origin.');
        }

        return $next($request);
    }
}
