<?php

/**
 * Class Keygen
 *
 * @category    Keygen
 * @package     Xpressengine\Keygen\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Keygen\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Keygen\Keygen as KeygenKeygen;

/**
 * Keygen 모듈의 파사드다.
 *
 * @method static string generate()
 *
 * @see KeygenKeygen
 *
 * @category    Keygen
 * @package     Xpressengine\Keygen\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
final class Keygen extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return KeygenKeygen::class;
    }
}
