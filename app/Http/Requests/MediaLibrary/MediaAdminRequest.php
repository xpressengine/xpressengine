<?php

/**
 * Class MediaAdminRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\MediaLibrary;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Class MediaAdminRequest
 *
 * @category    Http
 * @package     App\Http\Requests\MediaLibrary
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class MediaAdminRequest extends MediaUserRequest
{
    public function authorize(): bool
    {
        parent::authorize();

        if (! $this->currentUser->isAdmin()) {
            throw new HttpException(403, xe_trans('xe::msgNotPermitted'));
        }

        return true;
    }
}
