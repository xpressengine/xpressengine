<?php

/**
 * Class DebugConfigStore
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\AppConfig\Stores;

use Illuminate\Contracts\Config\Repository as ConfigRepository;

/**
 * Class DebugConfigStore
 *
 * application debug 설정 상태를 판별한다.
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class DebugConfigStore
{
    /**
     * Laravel application debug 설정 키.
     */
    private const string DEBUG_KEY = 'app.debug';

    public function __construct(
        private ConfigRepository $configRepository,
    ) {
    }

    /**
     * 현재 application debug mode가 활성화되어 있는지 판정한다.
     */
    public function isDebugEnabled(): bool
    {
        return $this->configRepository->get(self::DEBUG_KEY, false) === true;
    }
}
