<?php

/**
 * Class NotFoundWidgetBoxException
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
 * Class NotFoundWidgetBoxException
 *
 * 현재 조회 scope에서 요청한 WidgetBox를 찾지 못했음을 나타낸다.
 *
 * controller/handler는 이 예외를 통해 존재하지 않는 WidgetBox 접근과
 * site scope 밖의 접근을 동일한 not found 응답 경계로 처리한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class NotFoundWidgetBoxException extends WidgetException
{
    /**
     * WidgetBox 조회 실패에 대한 기본 오류 메시지다.
     *
     * @var non-empty-string
     */
    protected $message = 'WidgetBox not found.';
}
