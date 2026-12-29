<?php

/**
 * Class ConfigVO
 *
 * @category    Config
 * @package     Xpressengine\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Config;

use Closure;
use Illuminate\Support\Fluent;

/**
 * Class ConfigVO
 *
 * 특정 대상이 가지는 여러 값을 가지는 entity 클래스
 *
 * @category    Config
 * @package     Xpressengine\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ConfigVO extends Fluent
{
    /**
     * except closure values
     *
     * @return array
     */
    public function scalar()
    {
        return array_filter(
            $this->attributes,
            static fn ($value) => ! ($value instanceof Closure),
        );
    }

    /**
     * for "json_encode"
     */
    public function jsonSerialize(): array
    {
        return $this->scalar();
    }
}
