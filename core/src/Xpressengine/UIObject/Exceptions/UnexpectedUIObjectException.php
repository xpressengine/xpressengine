<?php

/**
 * Class UnexpectedUIObjectException
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Exceptions;

/**
 * Class UnexpectedUIObjectException
 *
 * UIObject 생성 결과가 호출자가 기대한 구현체와 다를 때 발생한다.
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UnexpectedUIObjectException extends UIObjectException
{
    protected $message = 'Expected UIObject [:expected] from [:id].';

    public function __construct(string $expectedClass, string $uiObjectId)
    {
        $arguments = [
            'expected' => $expectedClass,
            'id' => $uiObjectId,
        ];

        parent::__construct($arguments);
    }
}
