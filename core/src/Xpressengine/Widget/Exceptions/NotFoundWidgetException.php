<?php

/**
 * Class NotFoundWidgetException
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
 * Class NotFoundWidgetException
 *
 * Widget registry에서 요청 id에 대응하는 Widget class를 찾지 못했음을 나타낸다.
 *
 * 렌더링/설정/직렬화 진입점은 이 예외를 통해 등록되지 않은 widget 요청을
 * container 생성 실패와 구분해 처리한다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class NotFoundWidgetException extends WidgetException
{
    /**
     * Widget registry 조회 실패에 대한 기본 오류 메시지다.
     *
     * @var non-empty-string
     */
    protected $message = 'Widget not found.';
}
