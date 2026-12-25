<?php

/**
 * Class ValueMustBeArrayException
 *
 * @category    Register
 * @package     Xpressengine\Register\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Register\Exceptions;

/**
 * Class ValueMustBeArrayException
 *
 * 배열 전용 레지스트리 조작이 스칼라 값과 충돌할 때 발생한다.
 *
 * [발생 조건]
 * - `prepend`, `push` 같은 배열 전용 API 호출 시 대상 키 값이 배열이 아닐 때
 *
 * @category    Register
 * @package     Xpressengine\Register
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ValueMustBeArrayException extends RegisterException
{
    /**
     * 예외 메시지 기본값.
     *
     * @var string
     */
    protected $message = 'The value of the specified key is not an array type.';
}
