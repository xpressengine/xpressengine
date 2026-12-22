<?php

/**
 * Class InvalidIDException
 *
 * @category    Widget
 * @package     Xpressengine\Widget\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Widget\Exceptions;

/**
 * WidgetBox id 형식이 저장 규칙을 만족하지 않음을 나타낸다.
 *
 * WidgetBox id는 permission name과 history scope 구성에 함께 쓰이므로,
 * dot 구분자를 포함한 값처럼 경계 해석을 흐릴 수 있는 입력을 저장 전에 차단한다.
 */
final class InvalidIDException extends WidgetException
{
    /**
     * id 형식 검증 실패에 대한 기본 오류 메시지다.
     *
     * @var non-empty-string
     */
    protected $message = 'ID must not contain dot(.) character';
}
