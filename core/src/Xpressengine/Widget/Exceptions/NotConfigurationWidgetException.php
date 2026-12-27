<?php

/**
 * Class NotConfigurationWidgetException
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
 * Class NotConfigurationWidgetException
 *
 * Widget 실행에 필요한 설정 payload가 없음을 나타낸다.
 *
 * Widget 구현체가 설정 기반 렌더링을 전제하지만
 * 호출부에서 필요한 config를 제공하지 않은 경우를 도메인 예외로 표현한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class NotConfigurationWidgetException extends WidgetException
{
    /**
     * 설정 누락에 대한 기본 오류 메시지다.
     *
     * @var non-empty-string
     */
    protected $message = 'Widget configuration is not set.';
}
