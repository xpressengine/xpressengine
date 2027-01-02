<?php

declare(strict_types=1);

namespace App\Listeners;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Http\Request;

final class PluginPagination
{
    public static function board(callable $next, Request $request, ConfigEntity $config, ?string $id = null): mixed
    {
        if (! self::validSize($config->get('perPage'))) {
            // Board uses the same value for division in pageResolver and for paginate().
            $config = clone $config;
            $config->fill(['vars' => json_encode(['perPage' => 10] + $config->getPureAll(), JSON_THROW_ON_ERROR)]);
        }

        $page = $next($request, $config, $id);

        if ($id === null && $page instanceof LengthAwarePaginator
            && $page->currentPage() > $page->lastPage()
            && $request === request() && $request->isMethod('GET') && ! $request->expectsJson()
            && $request->query('page') !== null) {
            if ($page->total() === 0) {
                // There is no last result to fetch. Render the empty state without a stale previous link.
                return (new LengthAwarePaginator($page->getCollection(), 0, $page->perPage(), 1, $page->getOptions()))
                    ->appends($request->except('page'));
            }

            throw new HttpResponseException(redirect()->to($request->fullUrlWithQuery(['page' => $page->lastPage()])));
        }

        return $page;
    }

    public static function comments(callable $next, Request $request, ConfigEntity $config, mixed $query): mixed
    {
        $size = $config->get('perPage');

        if (! self::validSize($request->get('perPage', $size))) {
            $request = clone $request;
            $request->attributes->set('perPage', self::validSize($size) ? $size : 20);
        }

        return $next($request, $config, $query);
    }

    private static function validSize(mixed $size): bool
    {
        return (is_int($size) || is_string($size) && ctype_digit($size)) && (int) $size > 0;
    }
}
