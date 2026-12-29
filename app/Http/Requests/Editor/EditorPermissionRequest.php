<?php

/**
 * Class EditorPermissionRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Editor;

use App\Http\Requests\Concerns\PermissionGrantRequest;

/**
 * Class EditorPermissionRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorPermissionRequest extends PermissionGrantRequest
{
    public const array ABILITIES = [
        'html',
        'tool',
        'upload',
        'download',
    ];
}
