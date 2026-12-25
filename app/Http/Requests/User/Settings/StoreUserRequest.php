<?php

/**
 * Class StoreUserRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\User\UserHandler;

/**
 * Class StoreUserRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StoreUserRequest extends FormRequest
{
    use HasUserFields;

    public function rules(UserHandler $handler): array
    {
        return [
            'email' => [
                'email',
                'required',
            ],
            'password' => [
                'required',
                'xe_password',
            ],
        ] + $this->userFieldRules($handler);
    }
}
