<?php

/**
 * Class NotFoundWidgetBoxHistoryException
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Exceptions;

/**
 * Class NotFoundWidgetBoxHistoryException
 *
 * WidgetBox 이력 조회에서 대상 history row를 찾지 못했음을 나타낸다.
 *
 * history id로 직접 조회한 결과가 없을 때 복원/미리보기 흐름을 중단하고,
 * 호출부가 WidgetBox 본문과 이력 본문을 같은 not found 계열로 다루게 한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class NotFoundWidgetBoxHistoryException extends WidgetException
{
    /**
     * WidgetBox history 조회 실패에 대한 기본 오류 메시지다.
     *
     * @var non-empty-string
     */
    protected $message = 'WidgetBox history not found.';
}
