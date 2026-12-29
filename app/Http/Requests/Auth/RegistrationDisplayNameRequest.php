<?php

/**
 * Class RegistrationDisplayNameRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Xpressengine\User\UserHandler;

/**
 * Class RegistrationDisplayNameRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegistrationDisplayNameRequest extends FormRequest
{
    public function displayName(): string
    {
        return $this->validated('display_name');
    }

    public function rules(): array
    {
        return [
            'display_name' => [
                'required',
                'string',
            ],
        ];
    }

    public function availabilityError(): ?string
    {
        try {
            app(UserHandler::class)->validateDisplayName(trim($this->displayName()));
        } catch (ValidationException $exception) {
            return $exception->errors()['display_name'][0];
        }

        return null;
    }
}
