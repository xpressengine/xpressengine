<?php

/**
 * Class ProxyFileWriteException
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
 * Class ProxyFileWriteException
 *
 * 프록시 파일을 디스크에 기록하거나 디렉터리를 만들 수 없을 때 발생한다.
 *
 * @category    Interception
 * @package     Xpressengine\Interception\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ProxyFileWriteException extends InterceptionException
{
    /**
     * 기록에 실패한 프록시 파일 경로를 예외 메시지에 반영한다.
     */
    public function __construct(string $path, int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct([], $code, $previous);

        $this->setMessage(
            sprintf('프록시 파일을 기록할 수 없습니다: %s', $path),
        );
    }
}
