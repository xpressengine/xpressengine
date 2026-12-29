<?php

/**
 * Interface NormalizesValue
 *
 * @category    UIObjects
 * @package     App\UIObjects\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\UIObjects\Contracts;

/**
 * Interface NormalizesValue
 *
 * Form 하위 UIObject가 렌더링용 입력값을 별도 payload로 정규화할 수 있음을 나타낸다.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface NormalizesValue
{
    /**
     * 현재 UIObject가 실제로 사용할 정규화된 value payload를 반환한다.
     */
    public function toNormalizeValue(): mixed;
}
