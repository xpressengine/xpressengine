<?php

/**
 * Interface Decomposer
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Decomposers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tag\Decomposers\Contracts;

/**
 * Interface Decomposer
 *
 * 검색용 비교에 맞게 태그 단어를 분해 문자열로 변환한다.
 *
 * @category    Tag
 * @package     Xpressengine\Tag\Decomposers\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface Decomposer
{
    /**
     * 같은 입력에 대해 항상 같은 분해 결과를 반환한다.
     */
    public function execute(string $string): string;
}
