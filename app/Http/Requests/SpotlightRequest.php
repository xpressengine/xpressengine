<?php

/**
 * Class SpotlightRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\UserInterface;

/**
 * Class SpotlightRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class SpotlightRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        abort_unless($user instanceof UserInterface, 401);

        return $user->isManager();
    }

    protected function failedAuthorization(): void
    {
        throw new AccessDeniedHttpException();
    }
}
