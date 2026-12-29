<?php

/**
 * Class Builder
 *
 * @category    Database
 * @package     Xpressengine\Database\Eloquent
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Database\Eloquent;

use Closure;
use Illuminate\Database\Eloquent\Builder as OriginBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use InvalidArgumentException;
use Xpressengine\Database\DynamicQuery;
use Xpressengine\Database\ProxyManager;

/**
 * Class Builder
 *
 * @category    Database
 * @package     Xpressengine\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @template TModel of \Illuminate\Database\Eloquent\Model
 * @extends OriginBuilder<TModel>
 */
class Builder extends OriginBuilder
{
    /**
     * @var DynamicQuery
     */
    protected $query;

    /**
     * get proxy manager
     *
     * @return ProxyManager|null
     */
    public function getProxyManager()
    {
        return $this->query->getProxyManager();
    }

    /**
     * 관리자 검색은 표시 언어와 관계없이 등록된 번역문 전체를 대상으로 한다.
     */
    public function whereAnyTranslationLike(string $column, string $pattern): static
    {
        $qualified = $this->translationColumn($column);
        $this->query->whereNested(static function (QueryBuilder $query) use ($qualified, $pattern) {
            $query->whereRaw(
                "substr({$qualified}, 1, 6) <> 'user::' and {$qualified} like ?",
                [$pattern],
            )
                ->orWhereExists(static function (QueryBuilder $lines) use ($qualified, $pattern) {
                    $lines->selectRaw('1')->from('translation')
                        ->where('namespace', 'user')
                        ->whereRaw("substr({$qualified}, 1, 6) = 'user::'")
                        ->whereRaw("item = substr({$qualified}, 7)")
                        ->where('value', 'like', $pattern);
                });
        });

        return $this;
    }

    /**
     * @param list<string> $locales In display priority order.
     */
    public function whereTranslated(
        string $column,
        string $operator,
        string $value,
        array $locales,
        string $boolean = 'and',
    ): static {
        $this->query->where(
            $this->translatedValue($column, $locales),
            $operator,
            $value,
            $boolean,
        );

        return $this;
    }

    /**
     * @param list<string> $locales In display priority order.
     */
    public function orderByTranslated(string $column, array $locales, string $direction = 'asc'): static
    {
        $this->query->orderBy(
            $this->translatedValue($column, $locales),
            $direction,
        );

        return $this;
    }

    private function translationColumn(string $column): string
    {
        if (! $this->model instanceof DynamicModel || ! $this->model->isTranslatable($column)) {
            throw new InvalidArgumentException("Attribute [{$column}] is not translatable.");
        }

        return $this->query->getGrammar()->wrap($this->model->qualifyColumn($column));
    }

    /**
     * @param list<string> $locales
     */
    private function translatedValue(string $column, array $locales): Closure
    {
        if ($locales === []) {
            throw new InvalidArgumentException('A locale priority is required.');
        }

        $qualified = $this->translationColumn($column);

        $lines = $this->query->newQuery()->from('translation')
            ->select('value')
            ->where('namespace', 'user')
            ->whereRaw("item = substr({$qualified}, 7)")
            ->whereIn('locale', $locales);

        foreach ($locales as $locale) {
            $lines->orderByRaw(
                'case when locale = ? then 0 else 1 end',
                [$locale],
            );
        }

        $lines->limit(1);

        return static fn (QueryBuilder $query) => $query->selectRaw(
            "case when substr({$qualified}, 1, 6) = 'user::' then coalesce((".$lines->toSql()."), '') else {$qualified} end",
            $lines->getBindings(),
        );
    }
}
