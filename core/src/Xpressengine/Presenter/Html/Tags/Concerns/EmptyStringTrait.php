<?php

/**
 * Trait EmptyStringTrait
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter\Html\Tags\Concerns;

/**
 * Trait EmptyStringTrait
 *
 * Presenter tag 객체가 문자열 context에서 즉시 출력되지 않도록 빈 문자열을 반환한다.
 *
 * tag 인스턴스는 생성·설정 단계에서 static registry에 상태를 등록하고,
 * 실제 출력은 각 tag class의 `output()` 또는 `render()` 흐름에서 수행된다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter\Html\Tags\Concerns
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
trait EmptyStringTrait
{
    /**
     * 객체가 echo/문자열 변환될 때 직접 HTML을 노출하지 않는다.
     */
    public function __toString(): string
    {
        return '';
    }
}
