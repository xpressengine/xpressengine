<?php

/**
 * Class IDNotFoundException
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
 * Class IDNotFoundException
 *
 * WidgetBox 처리 경계에서 필수 id를 해석할 수 없음을 나타낸다.
 *
 * 입력 payload, 모델 attribute, 문자열 인자 중 어느 경로에서도
 * 저장 가능한 id를 만들 수 없을 때 호출자에게 식별자 누락을 알린다.
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class IDNotFoundException extends WidgetException
{
    /**
     * id 누락 또는 복원 실패에 대한 기본 오류 메시지다.
     *
     * @var non-empty-string
     */
    protected $message = 'ID not found.';
}
