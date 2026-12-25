<?php

/**
 * Class MenuPermissionRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Menu;

use App\Http\Requests\Concerns\PermissionGrantRequest;
use Xpressengine\Menu\MenuHandler;

/**
 * Class MenuPermissionRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Menu
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MenuPermissionRequest extends PermissionGrantRequest
{
    public const array ABILITIES = [
        MenuHandler::ACCESS,
        MenuHandler::VISIBLE,
    ];
}
