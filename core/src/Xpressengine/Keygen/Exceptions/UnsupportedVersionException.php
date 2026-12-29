<?php

/**
 * Class UnsupportedVersionException
 *
 * @category    Keygen
 * @package     Xpressengine\Keygen\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Keygen\Exceptions;

/**
 * Class UnsupportedVersionException
 *
 * 지원하지 않는 UUID 버전에 대한 예외다.
 *
 * 호출자가 지원 범위를 벗어난 UUID 버전을 요청할 때 발생한다.
 *
 * @category    Keygen
 * @package     Xpressengine\Keygen\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UnsupportedVersionException extends KeygenException
{
    /**
     * @var string
     */
    protected $message = 'UUID 버전 [:version]은(는) 지원되지 않습니다. 지원 버전: :supported_versions';
}
