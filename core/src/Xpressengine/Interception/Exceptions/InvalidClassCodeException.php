<?php

/**
 * Class InvalidClassCodeException
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Interception\Exceptions;

use Throwable;

/**
 * Class InvalidClassCodeException
 *
 * 생성된 프록시 클래스 코드가 유효하지 않을 때 발생한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InvalidClassCodeException extends InterceptionException
{
    /**
     * 프록시 코드가 파이프 처리 또는 reflection 전제와 맞지 않을 때 고정 메시지를 사용한다.
     */
    public function __construct(int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct([], $code, $previous);

        $this->setMessage('프록시 클래스 코드가 올바르지 않습니다.');
    }
}
