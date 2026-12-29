<?php

/**
 * Class AbstractImporter
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Spotlight\Importers;

use Xpressengine\Spotlight\Importers\Concerns\SpotlightImporter;
use Xpressengine\Spotlight\SpotlightEntity;

/**
 * Class AbstractImporter
 *
 * 지원되는 도메인 객체를 하나 이상의 Spotlight 검색 엔티티로 정규화한다.
 *
 * @category    Spotlight
 * @package     Xpressengine\Spotlight\Importers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
abstract class AbstractImporter implements SpotlightImporter
{
    /**
     * 입력값을 Spotlight 엔티티로 변환한다.
     *
     * @return SpotlightEntity|array<int, SpotlightEntity>|mixed
     */
    final public function convert(mixed $value): mixed
    {
        return $this->importItems($value);
    }

    /**
     * 주어진 값이 현재 importer의 처리 대상인지 판단한다.
     */
    final public function isValid(mixed $value): bool
    {
        return $this->supportsValue($value);
    }

    /**
     * 주어진 값을 Spotlight 항목으로 정규화한다.
     *
     * @return SpotlightEntity|array<int, SpotlightEntity>|mixed
     */
    abstract protected function importItems(mixed $value): mixed;

    /**
     * 주어진 값이 현재 importer의 처리 대상인지 판단한다.
     */
    abstract protected function supportsValue(mixed $value): bool;
}
