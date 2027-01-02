<?php

declare(strict_types=1);

namespace App\Listeners;

use Xpressengine\Config\ConfigEntity;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Http\Request;
use Xpressengine\Plugins\Board\Models\Board;

final class BoardKeywordSearch
{
    /**
     * @param Builder<Board> $query
     *
     * @return Builder<Board>
     */
    public static function apply(callable $next, Builder $query, Request $request, ConfigEntity $config): Builder
    {
        $filters = $request;

        foreach (['title_pure_content' => 'pure_content', 'title_content' => 'content'] as $key => $column) {
            $term = $request->get($key);

            if (! is_string($term) || strpbrk($term, '&<>"%_\\') === false) {
                continue;
            }

            // Shadow only Board's get() check. Dynamic fields, pagination and visibility use the original input.
            if ($filters === $request) {
                $filters = clone $request;
            }
            $filters->attributes->set($key, '');

            // Board stores encoded titles and purified text, but editor HTML may contain either form.
            $literal = htmlspecialchars_decode($term, ENT_COMPAT | ENT_HTML401);
            $encoded = htmlspecialchars($term, ENT_COMPAT | ENT_HTML401, 'UTF-8', false);
            $query->where(static function ($matches) use ($column, $literal, $encoded): void {
                $pattern = self::pattern($literal);
                $matches->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$pattern]);

                if ($literal !== $encoded) {
                    $pattern = self::pattern($encoded);
                    $matches->orWhereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("{$column} LIKE ? ESCAPE '!'", [$pattern]);
                }
            });
        }

        return $next($query, $filters, $config);
    }

    private static function pattern(string $term): string
    {
        return '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }
}
