<?php

/**
 * Class UpdatePasswordRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\User\Models\User;

/**
 * Class UpdatePasswordRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdatePasswordRequest extends FormRequest
{
    public function password(): mixed
    {
        return $this->validated('password');
    }

    public function currentPassword(): ?string
    {
        return $this->validated('current_password');
    }

    public function authorize(): bool
    {
        if (! $this->user() instanceof User) {
            throw new HttpException(401, 'Unauthenticated.');
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'sometimes',
                'nullable',
                'string',
            ],
            'password' => [
                'required',
                'confirmed',
                'xe_password',
            ],
        ];
    }
}
