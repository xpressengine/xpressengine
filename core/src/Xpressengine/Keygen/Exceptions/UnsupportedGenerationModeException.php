<?php

/**
 * Class UnsupportedGenerationModeException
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
 * Class UnsupportedGenerationModeException
 *
 * 지원하지 않는 Keygen 생성 모드에 대한 예외다.
 *
 * 호출자가 `orderedUuid` 또는 `ulid` 외의 모드를 요청할 때 발생한다.
 *
 * @category    Keygen
 * @package     Xpressengine\Keygen\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UnsupportedGenerationModeException extends KeygenException
{
    /**
     * @var string
     */
    protected $message = 'UUID 생성 모드 [:mode]은(는) 지원되지 않습니다. 지원 모드: :supported_modes';
}
