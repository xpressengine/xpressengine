<?php

/**
 * Class WidgetBoxPermissionRequest
 *
 * @category    Http
 * @package     App\Http\Requests\WidgetBox
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\WidgetBox;

use App\Http\Requests\Concerns\PermissionGrantRequest;
use Xpressengine\Widget\Models\Policies\WidgetBoxPolicy;

/**
 * Class WidgetBoxPermissionRequest
 *
 * @category    Http
 * @package     App\Http\Requests\WidgetBox
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class WidgetBoxPermissionRequest extends PermissionGrantRequest
{
    public const array ABILITIES = [
        WidgetBoxPolicy::EDIT,
    ];
}
