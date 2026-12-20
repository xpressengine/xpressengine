<?php

/**
 * Class DebugConfig
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\AppConfig\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\AppConfig\Stores\DebugConfigStore;

/**
 * application debug 설정 판정을 정적 API로 노출한다.
 *
 * @method static bool isDebugEnabled()
 *
 * @see DebugConfigStore
 *
 * @category    AppConfig
 * @package     Xpressengine\AppConfig\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DebugConfig extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return DebugConfigStore::class;
    }
}
