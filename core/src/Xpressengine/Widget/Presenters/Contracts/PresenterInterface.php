<?php

/**
 * Interface PresenterInterface
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Presenters\Contracts;

/**
 * Interface PresenterInterface
 *
 * WidgetBox content 배열을 최종 출력 문자열로 변환하는 presenter 계약이다.
 *
 * 구현체는 layout 해석 방식이 달라도 호출자에게 일관된 HTML 문자열을 반환해야 한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Presenters\Contracts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
interface PresenterInterface
{
    /**
     * 해석된 WidgetBox layout 결과를 HTML 문자열로 반환한다.
     */
    public function render(): string;
}
