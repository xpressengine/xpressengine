<?php

/**
 * Class StubFileNotFoundException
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
 * Class StubFileNotFoundException
 *
 * 프록시 생성용 stub 파일을 찾을 수 없을 때 발생한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StubFileNotFoundException extends InterceptionException
{
    /**
     * 누락된 stub 경로를 예외 메시지에 반영해 배포/경로 문제를 추적하기 쉽게 한다.
     */
    public function __construct(string $path, int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct([], $code, $previous);

        $this->setMessage(
            sprintf('프록시 stub 파일을 찾을 수 없습니다: %s', $path),
        );
    }
}
