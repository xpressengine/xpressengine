<?php

/**
 * Interface SpotlightImporter
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight\Importers\Concerns;

use Xpressengine\Spotlight\SpotlightEntity;

/**
 * Interface SpotlightImporter
 *
 * 다양한 도메인 입력을 Spotlight 검색 엔티티로 정규화하는 importer 계약이다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface SpotlightImporter
{
    /**
     * 입력값을 하나 이상의 Spotlight 엔티티로 변환한다.
     *
     * @return SpotlightEntity|array<int, SpotlightEntity>|mixed
     */
    public function convert(mixed $value): mixed;

    /**
     * 주어진 값이 현재 importer의 처리 대상인지 판단한다.
     */
    public function isValid(mixed $value): bool;
}
