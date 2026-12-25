<?php

/**
 * Class SpotlightEntityCollection
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Class SpotlightEntityCollection
 *
 * Spotlight 엔티티만 다루는 타입 제한 컬렉션이다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @extends Collection<string, SpotlightEntity>
 */
final class SpotlightEntityCollection extends Collection
{
    /**
     * 입력 항목을 SpotlightEntity로 정제하고 엔티티 식별자를 컬렉션 키로 고정한다.
     *
     * @param iterable<array-key, mixed> $items
     */
    public function __construct(iterable $items = [])
    {
        // 입력값을 SpotlightEntity만 남기고, 식별자 기반 조회를 위해 엔티티 id를 컬렉션 키로 정규화한다.
        $entities = (new Collection($items))
            ->filter(
                static fn (mixed $item): bool => $item instanceof SpotlightEntity,
            )
            ->mapWithKeys(
                static fn (SpotlightEntity $item): array => [
                    $item->getId() => $item,
                ],
            );

        parent::__construct($entities->all());
    }

    /**
     * 제목과 설명을 대상으로 대소문자 구분 없는 부분 문자열 검색을 수행한다.
     *
     * 빈 키워드는 필터 미적용으로 간주해 현재 컬렉션 복사본을 반환한다.
     */
    public function filterByKeyword(string $keyword): self
    {
        if ($keyword === '') {
            return new self($this->all());
        }

        $normalizedKeyword = Str::lower($keyword);

        // 제목/설명 중 하나라도 키워드를 포함하는 엔티티만 남긴다.
        $keywordMatchedEntities = $this->filter(
            static function (SpotlightEntity $spotlightEntity) use ($normalizedKeyword): bool {
                $normalizedTitle = Str::lower($spotlightEntity->getTitle());
                $normalizedDescription = Str::lower($spotlightEntity->getDescription() ?? '');

                if (Str::contains($normalizedTitle, $normalizedKeyword)) {
                    return true;
                }

                return Str::contains($normalizedDescription, $normalizedKeyword);
            },
        );

        return new self($keywordMatchedEntities->all());
    }

    /**
     * 지정한 링크를 가리키는 Spotlight 엔티티만 반환한다.
     */
    public function filterByLink(string $link): self
    {
        // 정확히 같은 링크를 가리키는 엔티티만 남긴다.
        $linkMatchedEntities = $this->filter(
            static fn (SpotlightEntity $spotlightEntity): bool => $spotlightEntity->getLink() === $link,
        );

        return new self($linkMatchedEntities->all());
    }
}
