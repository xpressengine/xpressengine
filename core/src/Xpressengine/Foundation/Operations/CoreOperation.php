<?php

/**
 * Class CoreOperation
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation\Operations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Foundation\Operations;

/**
 * Class CoreOperation
 *
 * XE 코어 업데이트 작업의 대상 버전을 보관한다.
 *
 * @category    Foundation
 * @package     Xpressengine\Foundation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CoreOperation extends Operation
{
    /**
     * 업데이트할 코어 버전을 설정한다.
     */
    public function version(string $version): self
    {
        $this->operationPayload['version'] = $version;

        return $this;
    }

    /**
     * 업데이트할 코어 버전을 반환한다.
     */
    public function getVersion(): ?string
    {
        return $this->getStringField(
            key: 'version',
        );
    }
}
