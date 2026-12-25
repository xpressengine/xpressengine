<?php

/**
 * Class SpotlightService
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight\Services;

use Xpressengine\Spotlight\Exceptions\SpotlightNotFoundException;
use Xpressengine\Spotlight\SpotlightContainer;
use Xpressengine\Spotlight\SpotlightEntity;
use Xpressengine\Spotlight\SpotlightEntityCollection;

/**
 * Class SpotlightService
 *
 * Spotlight 조회 유스케이스를 애플리케이션 레이어에 노출하는 서비스다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Services
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SpotlightService
{
    /**
     * Spotlight 조회에 필요한 컨테이너를 주입한다.
     */
    public function __construct(
        private SpotlightContainer $spotlightContainer,
    ) {
    }

    /**
     * 키워드와 링크 조건을 조합해 Spotlight 조회 결과를 반환한다.
     */
    public function search(?string $keyword = null, ?string $link = null): SpotlightEntityCollection
    {
        $items = $this->spotlightContainer->all();

        // 빈 문자열은 필터 미적용으로 간주하고, 실제 검색어가 있을 때만 키워드 필터를 적용한다.
        if ($keyword !== null && $keyword !== '') {
            $items = $items->filterByKeyword($keyword);
        }

        // 링크 조건도 동일하게 비어 있지 않을 때만 적용해 불필요한 컬렉션 순회를 피한다.
        if ($link !== null && $link !== '') {
            return $items->filterByLink($link);
        }

        return $items;
    }

    /**
     * 식별자로 Spotlight 엔티티 하나를 반환하고, 없으면 예외를 던진다.
     *
     * @throws SpotlightNotFoundException 요청한 식별자에 대응하는 Spotlight 엔티티가 없을 때
     */
    public function getOrFail(string $id): SpotlightEntity
    {
        $entity = $this->spotlightContainer->find($id);

        if (! $entity instanceof SpotlightEntity) {
            throw new SpotlightNotFoundException();
        }

        return $entity;
    }
}
